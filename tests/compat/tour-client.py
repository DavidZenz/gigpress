"""Optional installed tour check with a fresh read-only vdirsyncer and khal profile."""
import json
from pathlib import Path
import re
import subprocess
import sys
from zoneinfo import ZoneInfo

from icalendar import Calendar


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def command(name, *args):
    exe = Path(sys.executable).parent / name
    return subprocess.check_output([exe, '-c', root / (name + '.conf'), *args],
                                   stderr=subprocess.STDOUT, text=True, timeout=30)


def initialize():
    require(not any(root.iterdir()), 'A new calendar profile is required')
    local.mkdir()
    (root / 'vdirsyncer.conf').write_text(f'''[general]
status_path = "{root}/status"
[pair tour]
a = "source"
b = "local"
collections = null
[storage source]
type = "http"
url = "{url}"
read_only = true
[storage local]
type = "filesystem"
path = "{local}/"
fileext = ".ics"
''')
    (root / 'khal.conf').write_text(f'''[calendars]
[[tour]]
path = {local}/
type = calendar
[sqlite]
path = {root}/calendar.db
[locale]
local_timezone = Europe/Vienna
default_timezone = Europe/Vienna
dateformat = %Y-%m-%d
longdateformat = %Y-%m-%d
timeformat = %H:%M
''')
    command('vdirsyncer', 'discover')


def matches(description, summary):
    # Both tours have the same dates and note on unfiltered subscriptions.
    return marker in description and summary.startswith(performer)


def check(expected):
    command('vdirsyncer', 'sync')
    # The HTTP adapter assigns local IDs from content. The browser checks the original UIDs.
    imported = []
    for path in local.glob('*.ics'):
        for event in Calendar.from_ical(path.read_bytes()).walk('VEVENT'):
            if not matches(str(event.get('description', '')), str(event.get('summary', ''))):
                continue
            start = event.decoded('dtstart')
            if getattr(start, 'tzinfo', None):
                start = start.astimezone(ZoneInfo('Europe/Vienna'))
            imported.append((start.strftime('%Y-%m-%d'), int(event['sequence'])))
    require(sorted(imported) == sorted((r['date'], r['sequence']) for r in expected), 'Synced event or revision mismatch')
    year = expected[0]['date'][:4]
    fields = ['description', 'title', 'start-date', 'end-date', 'start-time', 'end-time', 'status']
    result = command('khal', 'list', '--once', *(arg for key in fields for arg in ('--json', key)),
                     year + '-03-01', year + '-06-30')
    events = [row for line in result.splitlines() if line for row in json.loads(line)
              if matches(row['description'], row['title'])]
    actual = sorted(tuple(e[field] for field in fields[2:]) for e in events)
    wanted = sorted((r['date'], r['end'], r['time'], r['time'], r['status']) for r in expected)
    require(actual == wanted, 'khal dates, times or cancellation differ from the twelve-show tour')
    return actual


if __name__ == '__main__':
    root = Path(sys.argv[1]).resolve(strict=True)
    require(root.name.startswith('tour-') and root.is_dir(), 'Use a temporary tour profile')
    local = root / 'local'
    marker = 'Tour — twelve independent performances'
    data = json.load(sys.stdin)
    url, performer = data['url'], data['performer']
    require(performer, 'An exact tour artist is required')
    require(re.fullmatch(r'http://127\.0\.0\.1:\d+/\?feed=gigpress-ical(?:-all|-stable|-filtered&artist=[13])?', url),
            'Loopback subscriptions only')
    history = root / 'checks.json'
    checks = json.loads(history.read_text()) if history.exists() else []
    require(data['stage'] == ['original', 'moved', 'restored', 'final'][len(checks)], 'Unexpected calendar stage')
    if not checks:
        initialize()
    require(f'url = "{url}"' in (root / 'vdirsyncer.conf').read_text(), 'Subscription URL changed')
    rows = data['rows']
    require(len(rows) == 12, 'Expected exactly twelve independent shows')
    first = check(rows)
    require(check(rows) == first, 'Unchanged refresh added or removed shows')
    checks.append(dict(stage=data['stage'], refreshes=2, shows=len(rows), cancelled=sum(r['status'] == 'CANCELLED' for r in rows),
                       untimed=sum(not r['time'] for r in rows), sequences=sorted(r['sequence'] for r in rows)))
    history.write_text(json.dumps(checks, indent=2) + '\n')
