"""Replay the installed announcement and real subscriber evidence without accessing any client profile."""
import argparse
from datetime import datetime, timedelta, timezone
import json
from pathlib import Path
import re
from zoneinfo import ZoneInfo

from reader import require
from verify import checked_readers, same, verify_reader
from matrix import FLOOR, validate

STAGES = ('baseline', 'draft', 'edited', 'pending', 'old', 'before', 'due', 'after', 'move', 'cancel')


def reference():
    """Calculate venue clocks with IANA zones, independently of the CSV generator's fixed offsets."""
    def stamp(day):
        return day.astimezone(timezone.utc).strftime('%Y%m%dT%H%M%SZ')

    def show(index, stage):
        zone = ('Europe/Vienna', 'Europe/London', 'America/New_York')[max(index, 0) % 3]
        first = datetime(2027, 7, 12, 20, tzinfo=ZoneInfo(zone))
        moved = index == 5 and stage in ('move', 'cancel')
        start = first + timedelta(days=-1 if index < 0 else index * 2 + int(moved))
        room = {-1: 'Opening Hall', 3: 'Replacement Hall'}.get(index, f'Tour Room {index + 1:02d}')
        cancelled = index == 7 and stage == 'cancel'
        return dict(artist='Transit Quartet', room=room, start=stamp(start), end=stamp(start + timedelta(days=1)),
                    status='cancelled' if cancelled else 'active')

    return {stage: [show(i, stage) for i in range(-1, 30 if stage in ('due', 'after', 'move', 'cancel') else 0)]
            for stage in STAGES}


def validate_matrix(matrix):
    require(re.fullmatch('[0-9a-f]{40}', matrix['commit'])
            and all(re.fullmatch('[0-9a-f]{64}', matrix[key]) for key in ('sha256', 'manifest_sha256')),
            'Missing candidate identity')
    validate(matrix, matrix['commit'], matrix['sha256'], matrix['manifest_sha256'],
             rehearsal=matrix['version'] if matrix['purpose'] == 'rehearsal' else None)


def verify(matrix, reports):
    validate_matrix(matrix)
    jobs = {row['wordpress']: row['publication_tour'] for row in matrix['results']
            if row['name'].startswith('publication-')}
    require(set(jobs) == set(FLOOR.values()) and len(reports) == len(jobs),
            'Expected one installed publication job and reader report per WordPress line')
    expected = reference()
    for report in reports:
        candidate = report['candidate']
        wp = candidate['wordpress']
        require(same(jobs.pop(wp, None), candidate), 'Missing, duplicate or stale installed publication evidence')
        for reader in checked_readers(report):
            verify_reader(reader, candidate, expected)
    require(not jobs and reports[0]['image'] == reports[1]['image']
            and same(reports[0]['readers'], reports[1]['readers']), 'Publication readers differ between sites')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('matrix', type=Path)
    parser.add_argument('observations', type=Path, help='Private observations directory or retained JSON array')
    parser.add_argument('--save', type=Path, help='Write a new file containing the checked observations')
    args = parser.parse_args()
    evidence = args.observations
    reports = ([json.loads(p.read_text()) for p in sorted(evidence.glob('publication-*.json'))]
               if evidence.is_dir() else json.loads(evidence.read_text()))
    verify(json.loads(args.matrix.read_text()), reports)
    if args.save:
        with args.save.open('x') as output:
            json.dump(reports, output, indent=2)
            output.write('\n')
    steps = [s for report in reports for r in report['readers'] for s in r['history']]
    print(f"PASS: {sum(s['refreshes'] for s in steps)} refreshes, "
          f"{sum(s['refreshes'] * s['shows'] for s in steps):,} displayed events across both publication sites.")
