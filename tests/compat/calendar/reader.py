"""Read the installed calendar through a disposable HTTP subscription and a local khal database."""
from datetime import datetime, timedelta, timezone
from importlib.metadata import version
import json
from pathlib import Path
import re
import subprocess
import sys
from zoneinfo import ZoneInfo


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def validate(url, zone):
    require(re.fullmatch(r'http://127\.0\.0\.1:\d+/\?feed=gigpress-ical-filtered&artist=[1-9]\d*', url),
            'Only the disposable filtered subscription is allowed')
    require(zone in ('America/Los_Angeles', 'Pacific/Auckland'), 'Unexpected display timezone')


def display(rows, zone):
    """Convert fixed UTC boundaries independently of WordPress. Reader end dates are inclusive."""
    def local(value):
        if value.endswith('Z'):
            point = datetime.strptime(value, '%Y%m%dT%H%M%SZ').replace(tzinfo=timezone.utc)
            return point.astimezone(ZoneInfo(zone))
        return datetime.strptime(value, '%Y%m%d').date()

    require(rows and len(rows) == len({row['room'] for row in rows}), 'Missing or duplicate reference shows')
    artist = rows[0].get('artist', 'Meridian Trio')
    sizes = {'Meridian Trio': (12,), 'Transit Quartet': (1, 31)}
    require(len(rows) in sizes.get(artist, ()) and all(row.get('artist', 'Meridian Trio') == artist for row in rows),
            'Wrong calendar or reference count')
    for row in rows:
        first, last = local(row['start']), local(row['end'])
        if not isinstance(last, datetime):
            last -= timedelta(days=1)
        yield (artist + ' at ' + row['room'], first, last,
               'CANCELLED' if row['status'] == 'cancelled' else 'CONFIRMED', row['sequence'])


def view(client, expected):
    def label(point):
        return point.strftime('%A, %B %-d, %Y at %H:%M' if isinstance(point, datetime)
                              else '%A, %B %-d, %Y All Day')

    def clock(point):
        return point.strftime('%H:%M') if isinstance(point, datetime) else ''

    if client == 'Thunderbird':
        return sorted((name, label(first), label(last), status)
                      for name, first, last, status, _ in expected)
    require(client == 'khal', 'Unknown calendar reader')
    return sorted((name, first.strftime('%Y-%m-%d'), last.strftime('%Y-%m-%d'),
                   clock(first), clock(last), status) for name, first, last, status, _ in expected)


def command(name, *args):
    exe = Path(sys.executable).parent / name
    return subprocess.check_output([exe, '-c', root / (name + '.conf'), *args],
                                   stderr=subprocess.STDOUT, text=True, timeout=30)


def initialize():
    require(not any(root.iterdir()), 'Use a fresh subscription directory')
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
local_timezone = {zone}
default_timezone = {zone}
dateformat = %Y-%m-%d
longdateformat = %Y-%m-%d
timeformat = %H:%M
''')
    command('vdirsyncer', 'discover')


def check(expected):
    from icalendar import Calendar
    command('vdirsyncer', 'sync')
    # The HTTP adapter assigns its own UIDs. The browser checks the originals separately.
    stored = []
    for path in local.glob('*.ics'):
        for event in Calendar.from_ical(path.read_bytes()).walk('VEVENT'):
            start, end = event.decoded('dtstart'), event.decoded('dtend')
            if not isinstance(end, datetime):
                end -= timedelta(days=1)
            stored.append((str(event['summary']), start, end, str(event['status']), int(event['sequence'])))
    require(sorted(stored) == sorted(expected), 'Synced event, timezone, status or revision mismatch')
    fields = ['title', 'start-date', 'end-date', 'start-time', 'end-time', 'status']
    year = str(expected[0][1].year)
    output = command('khal', 'list', '--once', *(arg for key in fields for arg in ('--json', key)),
                     year + '-03-01', year + '-12-20')
    actual = sorted(tuple(row[field] for field in fields)
                    for line in output.splitlines() if line for row in json.loads(line))

    wanted = view('khal', expected)
    require(actual == wanted, f'khal display mismatch in {zone}: {set(actual) ^ set(wanted)}')
    return actual


if __name__ == '__main__':
    root = Path(sys.argv[1]).resolve(strict=True)
    require(root.name.startswith('tour-') and root.is_dir(), 'Use a temporary tour profile')
    local = root / 'local'
    data = json.load(sys.stdin)
    url, zone = data['url'], data['zone']
    validate(url, zone)
    if data['stage'] == 'baseline':
        initialize()
    require(f'url = "{url}"' in (root / 'vdirsyncer.conf').read_text(), 'Subscription changed')
    require(f'local_timezone = {zone}' in (root / 'khal.conf').read_text(), 'Timezone changed')
    expected = list(display(data['rows'], zone))
    first = check(expected)
    require(check(expected) == first, 'Unchanged refresh produced a different list')
    print(json.dumps(dict(versions={name: version(name) for name in ('khal', 'vdirsyncer', 'icalendar')},
                          events=first, refreshes=2)))
