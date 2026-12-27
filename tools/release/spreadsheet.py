"""Round-trip 23- and 24-column exports in Calc and compare independent imports."""
import csv
import json
from pathlib import Path
import tempfile
from xml.etree import ElementTree
from zipfile import ZipFile

from matrix import ROOT, RUN, command, digest, require


def read(path):
    with path.open(encoding='utf-8-sig', newline='') as stream:
        return list(csv.reader(stream))


def transfer(script, *args):
    fixture = RUN + ['csv-fixture', '--action']
    start = json.loads(command(fixture + ['start', '--wp', '7.1.2', '--php', '8.3']))
    session = start['session']
    try:
        return command(['node', 'tests/compat/' + script, session, *args])
    finally:
        stop = json.loads(command(fixture + ['stop', '--session', session]))
        require(stop['cleanup'] == 'PASS', 'CSV site cleanup failed')


def exercise(work):
    def calc(*args):
        return command(['soffice', '-env:UserInstallation=' + (work / 'profile').as_uri(),
                        '--headless', *args])

    raw = work / 'export.csv'
    seed = ROOT / 'tests/compat/fixtures/csv/release.csv'
    transfer('release-csv.cjs', seed, raw)
    rows, reference = read(raw), read(seed)
    require(len(rows) == 3 and all(len(r) == 23 for r in rows) and rows[0] == reference[0]
            and sorted(rows[1:]) == sorted(reference[1:]), 'export changed fields')
    def verify_text(path, expected_rows):
        columns = '/'.join(f'{index}/2' for index in range(1, len(expected_rows[0]) + 1))
        options = f'44,34,76,1,{columns},1033,false,false,true,false,false,0,false,false,false'
        calc('--infilter=Text - txt - csv (StarCalc):' + options, '--convert-to', 'xlsx',
             '--outdir', path.parent, path)
        with ZipFile(path.with_suffix('.xlsx')) as book:
            strings = [''.join(t.itertext()) for t in ElementTree.fromstring(book.read('xl/sharedStrings.xml'))]
            cells = ElementTree.fromstring(book.read('xl/worksheets/sheet1.xml'))
            require(not cells.findall('.//{*}f'), 'unexpected formula')
            actual = {c.attrib['r']: strings[int(c.findtext('{*}v'))] for c in cells.findall('.//{*}c')
                      if c.attrib.get('t') == 's'}
            expected = {chr(65 + col) + str(row + 1): value for row, record in enumerate(expected_rows)
                        for col, value in enumerate(record) if value}
            require(actual == expected, 'Calc text import changed values')

    def round_trip(path, expected_rows):
        verify_text(path, expected_rows)
        saved = work / 'saved' / path.name
        saved.parent.mkdir(exist_ok=True)
        calc('--convert-to', 'csv:Text - txt - csv (StarCalc):44,34,76,1,,1033,true,false,true,false,false,0,false,false,false',
             '--outdir', saved.parent, path.with_suffix('.xlsx'))
        require(read(saved) == expected_rows, 'spreadsheet save changed fields')
        verify_text(saved, expected_rows)
        return saved

    saved = round_trip(raw, rows)
    destination = work / 'second.csv'
    transfer('release-csv.cjs', saved, destination)
    require(raw.read_bytes() == destination.read_bytes(), 'second export changed bytes')
    mapped = work / 'mapped.csv'
    transfer('custom-csv.cjs', mapped)
    require(mapped.read_bytes() == raw.read_bytes(), 'mapped import changed export bytes')
    # The first zoned site also receives a bad zone, a conflicting slot, a gap and a deselected show.
    expected = read(seed.with_name('release-timezones.csv'))
    require(expected[0] == reference[0] + ['Show timezone'] and len(expected) == 5, 'timezone source schema')
    extra = [expected[1].copy() for _ in range(4)]
    extra[0][-1] = 'Invalid/Zone'
    extra[1][-1] = 'Europe/London'
    extra[2][:3] = ['2027-03-14', '02:30:17', '']
    extra[3][:3] = ['2027-03-26', '20:00:17', '']
    upload = work / 'source.csv'
    with upload.open('w', encoding='utf-8', newline='') as stream:
        csv.writer(stream).writerows(expected + extra)
    zoned = work / 'zones.csv'
    transfer('release-csv.cjs', upload, zoned, 'source')
    zone_rows = read(zoned)
    require(zone_rows == expected[:1] + list(reversed(expected[1:])), 'unexpected timezone export')
    zone_saved = round_trip(zoned, zone_rows)
    final = work / 'zones-second.csv'
    transfer('release-csv.cjs', zone_saved, final, 'destination')
    require(zoned.read_bytes() == final.read_bytes(), 'second timezone export changed bytes')
    # Keep the capacity exercise off the five sites used to compare exported bytes.
    capacity = transfer('selection-csv.cjs')
    require('PASS sparse selection on two pages' in capacity
            and 'PASS 5,000 selected and imported with JavaScript disabled' in capacity, 'CSV capacity')
    return dict(client=calc('--version'), sites=3, fields=23, formulas=0, selection_rows=5000,
                sha256=digest(raw), mapped_sha256=digest(mapped),
                timezones=dict(sites=2, fields=24, formulas=0, imported=4, rejected=2, conflicts=1, unselected=1,
                               sha256=digest(zoned), reexport_sha256=digest(final)))


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as tmp:
        print(json.dumps(exercise(Path(tmp))))
