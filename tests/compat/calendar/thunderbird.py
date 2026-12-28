"""Observe a read-only Thunderbird subscription on an isolated virtual desktop."""
from datetime import datetime
from http.server import BaseHTTPRequestHandler, HTTPServer
import json
import os
from pathlib import Path
import re
import select
import subprocess
import sys
from tempfile import TemporaryDirectory
import time
from urllib.parse import urlsplit
from uuid import uuid4

import pyatspi

from reader import display, require, validate


def emit(**payload):
    print('TOUR ' + json.dumps(payload), flush=True)


class Subscription(BaseHTTPRequestHandler):
    """The container has no external interfaces. Relay only the actual subscription on loopback."""
    def do_GET(self):
        require(self.path == self.server.resource, 'Unexpected subscription path')
        emit(get=True)
        content = json.loads(sys.stdin.readline())['body'].encode('utf-8')
        require(content.startswith(b'BEGIN:VCALENDAR\r\n'), 'Invalid calendar response')
        self.send_response(200)
        self.send_header('Content-Type', 'text/calendar; charset=utf-8')
        self.send_header('Content-Length', str(len(content)))
        self.end_headers()
        self.wfile.write(content)
        self.server.served += 1

    def log_message(self, *args):
        pass


def profile(directory, zone, url):
    key = str(uuid4())
    settings = {
        'network.manage-offline-status': False, 'offline.startup_state': 0,
        'calendar.timezone.local': zone, 'calendar.timezone.useSystemTimezone': False,
        'calendar.list.sortOrder': key, 'calendar.ui.version': 3,
        'calendar.alarms.show': False, 'calendar.alarms.playsound': False,
        'mail.shell.checkDefaultClient': False, 'mail.startup.enabledMailCheckOnce': True,
        'mail.provider.enabled': False, 'mailnews.start_page.enabled': False,
        'mailnews.start_page_override.mstone': 'ignore', 'mail.tabs.firstTab.startup': False,
        'mail.accountwizard.deferstorage': True, 'mail.accountmanager.accounts': 'account1',
        'mail.accountmanager.defaultaccount': 'account1', 'mail.accountmanager.localfoldersserver': 'server1',
        'mail.account.account1.server': 'server1', 'mail.server.server1.hostname': 'Local Folders',
        'mail.server.server1.type': 'none', 'mail.server.server1.name': 'Local Folders',
        'mail.server.server1.userName': 'nobody', 'intl.locale.requested': 'en-US',
        'datareporting.policy.dataSubmissionEnabled': False, 'mail.winsearch.enable': False
    }
    calendar = {
        'name': 'Meridian tour', 'uri': url, 'type': 'ics', 'readOnly': True, 'disabled': False,
        'calendar-main-in-composite': True, 'calendar-main-default': True,
        'suppressAlarms': True, 'refreshInterval': 0, 'cache.enabled': False
    }
    settings.update({f'calendar.registry.{key}.{k}': v for k, v in calendar.items()})
    (directory / 'user.js').write_text(''.join(f'user_pref({json.dumps(k)}, {json.dumps(v)});\n'
                                               for k, v in settings.items()))


def xdo(*args):
    subprocess.run(['xdotool', *map(str, args)], check=True, timeout=8, stdout=subprocess.DEVNULL)


def until(probe, reason, seconds=20):
    end = time.monotonic() + seconds
    while time.monotonic() < end:
        value = probe()
        if value is not None and value is not False:
            return value
        time.sleep(0.2)
    raise RuntimeError(reason)


def find(role, name='', depth=7):
    def search(node, level):
        if node.getRoleName() == role and name in (node.name or ''):
            return node
        if level:
            for child in node:
                if child is not None:
                    result = search(child, level - 1)
                    if result is not None:
                        return result
        return None

    return search(pyatspi.Registry.getDesktop(0), depth)


def control(role, name=''):
    return until(lambda: find(role, name), 'Missing ' + role + ' ' + name)


def bounds(node):
    return node.queryComponent().getExtents(pyatspi.DESKTOP_COORDS)


def click(node):
    x, y, width, height = bounds(node)
    require(width > 0 and height > 0, 'Control is hidden')
    xdo('mousemove', x + width // 2, y + height // 2, 'click', 1)


def open_calendar():
    control('button', 'Calendar (Ctrl+3)')
    xdo('search', '--onlyvisible', '--class', 'thunderbird', 'windowfocus', 'key', 'ctrl+3')
    control('frame', 'Calendar - Mozilla Thunderbird')
    menu = control('menu', 'Events in the Next')
    click(menu.parent)
    xdo('sleep', '0.3', 'key', 'End', 'Return')
    control('menu', 'All Events')
    table = control('column header', 'Start').parent.parent
    # The column chooser has no accessible label. It is at the right edge of the table header.
    x, y, width, _ = bounds(table)
    header = bounds(table[0])
    xdo('mousemove', x + width - 10, y + header[3] // 2, 'click', 1)
    time.sleep(0.3)
    click(until(lambda: find('check menu item', 'Status', depth=10), 'Missing status option'))
    control('column header', 'Status')
    return table, control('button', 'Reload all calendars')


def read_table(table, rows, zone):
    def label(point):
        return point.strftime('%A, %B %-d, %Y at %H:%M' if isinstance(point, datetime)
                              else '%A, %B %-d, %Y All Day')

    wanted = sorted((name, label(first), label(last), status)
                    for name, first, last, status, _ in display(rows, zone))
    states = {'Canceled': 'CANCELLED', 'Confirmed': 'CONFIRMED'}
    deadline = time.monotonic() + 16
    previous = None
    while time.monotonic() < deadline:
        time.sleep(0.3)
        visible = []
        for row in table:
            if row is None or row.getRoleName() != 'table row':
                continue
            cells = [cell.name or '' for cell in row if cell is not None and cell.getRoleName() == 'table cell']
            if len(cells) == 5:
                visible.append((*cells[:3], states.get(cells[4], 'UNKNOWN')))
        visible.sort()
        if visible == wanted and previous == visible:
            return visible
        previous = visible
    raise RuntimeError(f'Thunderbird table mismatch in {zone}: {set(previous or []) ^ set(wanted)}')


def refresh(server, table, reload_button, rows, zone):
    # A provider may request the initial calendar as soon as the profile loads.
    if not select.select([server.socket], [], [], 0.3)[0]:
        xdo('key', 'Escape')
        click(reload_button)
    count = server.served
    server.handle_request()
    require(server.served == count + 1, 'Expected one subscribed HTTP GET')
    return read_table(table, rows, zone)


def run(url, zone, directory):
    parsed = urlsplit(url)
    profile(directory, zone, url)
    release = subprocess.check_output(['thunderbird', '--version'], text=True, timeout=15)
    version = re.search(r'Thunderbird (\S+)', release).group(1)
    with HTTPServer(('127.0.0.1', parsed.port), Subscription) as server:
        server.resource = parsed.path + '?' + parsed.query
        server.served = 0
        server.timeout = 20
        process = subprocess.Popen(['thunderbird', '-no-remote', '-profile', str(directory)],
                                   env=dict(os.environ, GNOME_ACCESSIBILITY='1', GTK_MODULES='atk-bridge',
                                            MOZ_ENABLE_WAYLAND='0'), stdout=subprocess.DEVNULL,
                                   stderr=subprocess.DEVNULL)
        try:
            table, reload_button = open_calendar()
            emit(ready=True)
            while line := sys.stdin.readline():
                rows = json.loads(line)['rows']
                first = refresh(server, table, reload_button, rows, zone)
                second = refresh(server, table, reload_button, rows, zone)
                require(first == second, 'Repeat refresh produced a different list')
                emit(versions={'thunderbird': version}, events=first, refreshes=2)
        finally:
            process.terminate()
            process.wait(timeout=10)


if __name__ == '__main__':
    with TemporaryDirectory(prefix='tour-') as folder:
        initial = json.loads(sys.stdin.readline())
        validate(initial['url'], initial['zone'])
        run(initial['url'], initial['zone'], Path(folder))
