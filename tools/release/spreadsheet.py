"""Round-trip a native export in Calc and compare a separate custom import."""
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
    columns = '/'.join(f'{index}/2' for index in range(1, 24))
    options = f'44,34,76,1,{columns},1033,false,false,true,false,false,0,false,false,false'

    def verify_text(path):
        calc('--infilter=Text - txt - csv (StarCalc):' + options, '--convert-to', 'xlsx',
             '--outdir', path.parent, path)
        with ZipFile(path.with_suffix('.xlsx')) as book:
            strings = [''.join(t.itertext()) for t in ElementTree.fromstring(book.read('xl/sharedStrings.xml'))]
            cells = ElementTree.fromstring(book.read('xl/worksheets/sheet1.xml'))
            require(not cells.findall('.//{*}f'), 'unexpected formula')
            actual = {c.attrib['r']: strings[int(c.findtext('{*}v'))] for c in cells.findall('.//{*}c')
                      if c.attrib.get('t') == 's'}
            expected = {chr(65 + col) + str(row + 1): value for row, record in enumerate(rows)
                        for col, value in enumerate(record) if value}
            require(actual == expected, 'Calc text import changed values')

    verify_text(raw)
    saved = work / 'saved' / raw.name
    saved.parent.mkdir()
    calc('--convert-to', 'csv:Text - txt - csv (StarCalc):44,34,76,1,,1033,true,false,true,false,false,0,false,false,false',
         '--outdir', saved.parent, raw.with_suffix('.xlsx'))
    require(read(saved) == rows, 'spreadsheet save changed fields')
    verify_text(saved)
    destination = work / 'second.csv'
    transfer('release-csv.cjs', saved, destination)
    require(raw.read_bytes() == destination.read_bytes(), 'second export changed bytes')
    mapped = work / 'mapped.csv'
    transfer('custom-csv.cjs', mapped)
    require(mapped.read_bytes() == raw.read_bytes(), 'mapped import changed export bytes')
    # Keep the capacity exercise off the three sites used to compare exported bytes.
    capacity = transfer('selection-csv.cjs')
    require('PASS sparse selection on two pages' in capacity
            and 'PASS 5,000 selected and imported with JavaScript disabled' in capacity, 'CSV capacity')
    return dict(client=calc('--version'), sites=3, fields=23, formulas=0, selection_rows=5000,
                sha256=digest(raw), mapped_sha256=digest(mapped))


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as tmp:
        print(json.dumps(exercise(Path(tmp))))
