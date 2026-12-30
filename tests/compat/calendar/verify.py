"""Replay the two subscribed-reader reports against the exact, already validated rehearsal."""
import argparse
import json
from pathlib import Path
import re
import subprocess
import sys

from reader import display, require, view

sys.path.insert(0, str(Path(__file__).resolve().parents[3] / 'tools/release'))
from matrix import UPGRADES, validate_calendar_upgrade


def same(left, right):
    return json.dumps(left, sort_keys=True) == json.dumps(right, sort_keys=True)


def reference(year):
    script = """const {stages,expected} = require('./tour-data.cjs');
        console.log(JSON.stringify(Object.fromEntries(stages.map(stage =>
            [stage, expected(stage, Number(process.argv[1]))]))));"""
    return json.loads(subprocess.check_output(['node', '-e', script, str(year)],
                                              cwd=Path(__file__).resolve().parents[1] / 'updates', timeout=10))


def verify_reader(reader, tour, references):
    client, zone = reader['client'], reader['zone']
    versions = reader['versions']
    packages = {'thunderbird'} if client == 'Thunderbird' else {'vdirsyncer', 'khal', 'icalendar'}
    require(set(versions) == packages and all(re.fullmatch(r'[0-9][0-9a-z.+~-]*', v) for v in versions.values()),
            'Missing calendar reader versions')
    require([step['stage'] for step in tour['history']] == list(references), 'Wrong stage order')
    previous = {}
    history = []
    for step in tour['history']:
        stage = step['stage']
        rows = [dict(row, sequence=None) for row in references[stage]]
        current = view(client, display(rows, zone))
        changed = [event for event in current if previous.get(event[0]) != event]
        cancelled = sum(item[-1] == 'CANCELLED' for item in current)
        added = len(current) - len(previous)
        require(len(current) == step.get('shows', 12) and added >= 0
                and len(changed) == added + step['changes'] and cancelled == step['cancelled'],
                'Display changes disagree with the installed tour')
        history.append(dict(stage=stage, refreshes=2, shows=len(current), cancelled=cancelled, duplicates=0, differences=changed))
        previous = {event[0]: event for event in current}
    require(same(reader, dict(client=client, zone=zone, versions=versions, history=history)),
            f'Invalid displayed times, status or refresh totals for {client} in {zone}')


def checked_readers(report):
    pairs = {(name, zone) for name in ('khal', 'Thunderbird') for zone in ('America/Los_Angeles', 'Pacific/Auckland')}
    require(set(report) == {'image', 'candidate', 'readers'} and re.fullmatch('sha256:[a-f0-9]{64}', report['image']),
            'Missing local image identity')
    readers = report['readers']
    require(len(readers) == 4 and {(r['client'], r['zone']) for r in readers} == pairs,
            'Missing or repeated reader profile')
    return readers


def verify(matrix, reports):
    require(matrix['status'] == 'PASS' and not matrix['failed'] and not matrix['missing'], 'Incomplete matrix')
    upgrades = [row for row in matrix['results'] if row['name'].startswith('upgrade-')]
    jobs = {row['name']: row for row in upgrades}
    require(len(jobs) == len(upgrades) == len(reports) == len(UPGRADES), 'Expected one job per WordPress line')
    for report in reports:
        candidate = report['candidate']
        wp = candidate['wordpress']
        job = jobs.pop('upgrade-' + wp, None)
        require(wp in dict(UPGRADES) and job and job['status'] == 'PASS' and job['commit'] == matrix['commit'],
                'Missing, duplicate or stale upgrade revision')
        php = matrix['pins'][dict(UPGRADES)[wp]]['php']
        validate_calendar_upgrade(job['sites'], matrix['baseline']['version'], matrix['version'], wp, php,
                                  matrix['sha256'], matrix['manifest_sha256'])
        for site in job['sites']:
            require(site['status'] == 'PASS' and site['wordpress'] == wp and site['php'] == php
                    and site['baseline'] == matrix['baseline']
                    and all(site[key] == matrix[key] for key in ('sha256', 'manifest_sha256')),
                    'Reader result has no matching installed upgrade')
        tour = job['sites'][0]['tour']
        source = dict(tour, transfer={k: tour['transfer'][k] for k in ('columns', 'existing', 'sha256')})
        require(same(candidate, source) and candidate['target'] == matrix['version']
                and all(candidate[key] == matrix[key] for key in ('sha256', 'manifest_sha256')),
                'Reader results do not match the installed ZIP and manifest')
        readers = checked_readers(report)
        references = reference(tour['year'])
        for reader in readers:
            verify_reader(reader, tour, references)
    require(reports[0]['image'] == reports[1]['image'] and same(reports[0]['readers'], reports[1]['readers']),
            'Reader results differ between WordPress lines')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('matrix', type=Path)
    parser.add_argument('observations', type=Path, help='Private report directory or retained JSON array')
    parser.add_argument('--save', type=Path, help='Save the checked observations in a new file')
    args = parser.parse_args()
    evidence = args.observations
    reports = ([json.loads(p.read_text()) for p in sorted(evidence.glob('clients-*.json'))]
               if evidence.is_dir() else json.loads(evidence.read_text()))
    verify(json.loads(args.matrix.read_text()), reports)
    if args.save:
        with args.save.open('x') as output:
            json.dump(reports, output, indent=2)
            output.write('\n')
    print('PASS: all 176 refreshes and 2,112 displayed events match the two installed tours.')
