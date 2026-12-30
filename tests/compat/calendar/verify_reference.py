"""Check the four original Vienna subscriptions on both installed visitor sites, with and without scripts."""
import argparse
import json
from pathlib import Path

from reader import require
from verify import same
from verify_publication import validate_matrix


def history():
    stages = [('original', [0] * 12), ('moved', [0] * 9 + [1] * 3),
              ('restored', [0] * 9 + [2] * 3), ('final', [0] * 8 + [1, 3, 3, 3])]
    return [dict(stage=name, refreshes=2, shows=12, untimed=1, cancelled=int(name == 'final'), sequences=counts)
            for name, counts in stages]


def verify(matrix, reports):
    validate_matrix(matrix)
    expected = []
    for row in matrix['results']:
        if not row['name'].startswith('visitor-'):
            continue
        candidate = dict(wordpress=row['wordpress'], commit=row['commit'], target=matrix['version'],
                         sha256=row['sha256'], manifest_sha256=row['manifest_sha256'])
        for mode in ('js', 'native'):
            for route in ('all', 'filtered', 'regular', 'stable'):
                expected.append(dict(candidate=candidate, mode=mode, route=route, history=history()))

    def key(item):
        return item['candidate']['wordpress'], item['mode'], item['route']

    checked = sorted(reports, key=key)
    require(len(checked) == 16 and same(checked, sorted(expected, key=key)),
            'Missing, stale or inconsistent Vienna subscription history')
    return checked


def read_profiles(source):
    if not source.is_dir():
        return json.loads(source.read_text())
    reports = []
    for profile in source.glob('tour-*'):
        info = json.loads((profile / 'profile.json').read_text())
        checks = json.loads((profile / 'checks.json').read_text())
        reports.append(dict(**info, history=checks))
    return reports


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('matrix', type=Path)
    parser.add_argument('profiles', type=Path, help='Private reference directory or retained JSON array')
    parser.add_argument('--save', type=Path, help='Write only the checked candidate identities and counts')
    args = parser.parse_args()
    reports = verify(json.loads(args.matrix.read_text()), read_profiles(args.profiles))
    if args.save:
        with args.save.open('x') as output:
            json.dump(reports, output, indent=2)
            output.write('\n')
    print('PASS: 16 Vienna profiles, 128 refreshes and 1,536 event comparisons.')
