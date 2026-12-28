# Phase 27 independent HTTP comparison

The [rehearsal ZIP](27-ZIP-ACCEPTANCE.md) at `7721422` was extracted into two new visitor installations after the 129-job suite. The browser fixture checked the [installed files](../../../../tests/compat/run.sh) against the manifest inside each site. After the [layout tests](27-UI-REVIEW.md), a separate process calculated local and UTC times using Python 3.15.3 and `zoneinfo`. It read the same nine [synthetic shows](../../../../tests/compat/fixtures/public-clocks.php) over anonymous HTTP. It never navigated to Google or a ticket site.

| WordPress | PHP | iCalendar downloads | Structured events | RSS times | Google links | Unchanged reads |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| 7.0.9 | 8.6.1 | 9 | 18 | 9 | 32 | 10 |
| 7.1.5 | 8.3.38 | 9 | 18 | 9 | 32 | 10 |

Both comparisons passed. The shortcode and block each emitted nine structured events. Each of those views, related shows and RSS contained eight Google links. The cancelled show had only a cancellation download. Each individual event had a distinct UID. An unchanged request with the previous ETag returned HTTP 304 and no body for all nine downloads and the RSS feed. The date-only download ended a day after the last visible date. Real midnight in New York remained a timed event.

## Reproduction

From the repository root, follow the [visitor setup](../../../../tests/compat/README-public-timezones.md#read-the-schedule-as-a-visitor). Use the manifest-checked ZIP in a fresh visitor fixture and keep it running after `public-timezones.cjs`. Save the Python block in a private temporary file and run `python3 -B path/to/check.py "$session"` before stopping the fixture. The argument is the runner’s local session file. Keep assertions enabled. Use a Python installation with named timezone data. The runner reuses the already published test pages.

```python
from datetime import datetime, timedelta, timezone
from email.utils import parsedate_to_datetime
from html.parser import HTMLParser
from http.client import HTTPConnection
from pathlib import Path
from urllib.parse import urlsplit, parse_qs
from xml.etree import ElementTree
from zoneinfo import ZoneInfo
import json, re, subprocess, sys

# Use the fixture already populated by public-timezones.cjs. Make no external requests.
session = sys.argv[1]
base = json.loads(Path(session).read_text())['url']
assert re.fullmatch(r'http://127\.0\.0\.1:\d+', base)
fixture = json.loads(subprocess.check_output([
    'bash', 'tests/compat/run.sh', 'browser-fixture', '--action', 'public-clocks', '--session', session]))
year, ids = fixture['year'], fixture['ids']
assert len(ids) == len(set(ids.values())) == 9

def read(url, tag=None):
    parts = urlsplit(url)
    assert parts.scheme == 'http' and parts.netloc == urlsplit(base).netloc and not parts.fragment
    conn = HTTPConnection('127.0.0.1', parts.port, timeout=30)
    try:
        conn.request('GET', parts.path + '?' + parts.query, headers={'If-None-Match': tag} if tag else {})
        response = conn.getresponse()
        body, etag = response.read(), response.getheader('ETag')
        if tag:
            assert response.status == 304 and body == b'' and etag == tag
        else:
            assert response.status == 200
        return body.decode('utf-8'), etag
    finally:
        conn.close()

class Links(HTMLParser):
    def __init__(self, value):
        super().__init__()
        self.google, self.files, self.events = [], [], []
        self.schema = False
        self.feed(value)
        self.close()
    def handle_starttag(self, name, attrs):
        values = dict(attrs)
        if name == 'script':
            self.schema = values.get('type') == 'application/ld+json'
        if name != 'a':
            return
        href = values.get('href', '')
        target = urlsplit(href)
        args = parse_qs(target.query)
        if target.hostname == 'www.google.com' and target.path == '/calendar/event':
            assert args['trp'] == ['true'] and args['action'] == ['TEMPLATE']
            self.google.append(args['dates'][0])
        if args.get('feed') == ['gigpress-ical'] and 'show_id' in args:
            self.files.append(href)
    def handle_data(self, data):
        if self.schema:
            value = json.loads(data)
            if isinstance(value, list):
                self.events.extend(item for item in value if item.get('@type') == 'Event')
    def handle_endtag(self, name):
        if name == 'script':
            self.schema = False

rows = [
    ('span', '03-13', '20:00:17', 'America/New_York', 1),
    ('vienna', '07-15', '20:00:00', 'Europe/Vienna', 0),
    ('london', '07-15', '20:00:00', 'Europe/London', 0),
    ('newyork', '07-15', '20:00:00', 'America/New_York', 0),
    ('midnight', '07-16', '00:00:00', 'America/New_York', 0),
    ('cancel', '07-17', '20:00:00', 'UTC', 0),
    ('dates', '07-19', None, 'Europe/Vienna', 1),
    ('site', '07-21', '20:00:00', 'Europe/Vienna', 0),
    ('sold', '07-22', '20:00:00', 'Asia/Kathmandu', 0)
]
rss, etag = read(base + '/?feed=gigpress')
assert etag
read(base + '/?feed=gigpress', etag)
items = ElementTree.fromstring(rss).findall('./channel/item')
feed = {item.findtext('guid'): item for item in items}
assert len(feed) == len(items)
pages = {surface: Links(read(fixture['pages'][surface])[0]) for surface in ('shortcode', 'block', 'related')}
u, google, files = set(), [], []
for index, (name, day, clock, zone, span) in enumerate(rows):
    local = datetime.fromisoformat(f"{year}-{day}T{clock or '00:00:00'}").replace(tzinfo=ZoneInfo(zone))
    end = local + timedelta(days=span)
    iso = lambda t: t.isoformat() if clock else t.date().isoformat()
    value = lambda t: t.astimezone(timezone.utc).strftime('%Y%m%dT%H%M%SZ') if clock else t.strftime('%Y%m%d')
    start = value(local)
    stop = value(end + timedelta(days=0 if clock else 1)) if span else ''
    url = f"{base}/?feed=gigpress-ical&show_id={ids[name]}"
    files.append(url)
    if name != 'cancel':
        google.append(start + '/' + (stop or start))
    for surface in ('shortcode', 'block'):
        assert len(pages[surface].events) == 9, surface
        event = pages[surface].events[index]
        assert event['startDate'] == iso(local) and event.get('endDate') == (iso(end) if span else None), name
        if name == 'cancel':
            assert event['eventStatus'] == 'EventCancelled' and 'offers' not in event
    item = feed['#show-' + str(ids[name])]
    assert parsedate_to_datetime(item.findtext('pubDate')).isoformat() == local.isoformat(), name
    links = Links(item.findtext('description'))
    assert links.files == [url] and links.google == ([] if name == 'cancel' else google[-1:]), name
    body, tag = read(url)
    assert tag and body.count('BEGIN:VEVENT\r\n') == 1
    read(url, tag)
    lines = re.sub(r'\r\n[ \t]', '', body).split('\r\n')
    fields = dict(line.split(':', 1) for line in lines if ':' in line)
    kind = ';VALUE=DATE-TIME' if clock else ';VALUE=DATE'
    assert fields['DTSTART' + kind] == start and fields.get('DTEND' + kind, '') == stop, name
    assert fields['STATUS'] == ('CANCELLED' if name == 'cancel' else 'CONFIRMED')
    assert fields['UID'] and fields['UID'] not in u
    u.add(fields['UID'])
for surface, page in pages.items():
    assert page.google == google and page.files == files, surface
print('PASS', len(u), 'events, 18 structured records, 9 RSS times, 32 Google links, 10 conditional HTTP reads')
```
