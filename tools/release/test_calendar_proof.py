"""Offline contract checks for locally collected calendar evidence."""
from copy import deepcopy
import sys
import unittest
from unittest.mock import patch

import release
from test_release import passing_report

sys.path.insert(0, str(release.ROOT / 'tests/compat/calendar'))
import verify


class CalendarEvidenceTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.matrix = passing_report('fixture', 'a' * 64, 'b' * 64)
        cls.jobs = [job for job in cls.matrix['results'] if job['name'].startswith('upgrade-')]
        refs = verify.reference(2027)
        readers = []
        for zone in ('America/Los_Angeles', 'Pacific/Auckland'):
            for client in ('Thunderbird', 'khal'):
                versions = {'thunderbird': '1.0'} if client == 'Thunderbird' else dict(khal='1', vdirsyncer='1', icalendar='1')
                previous, history = [], []
                for stage, rows in refs.items():
                    points = verify.display([dict(row, sequence=0) for row in rows], zone)
                    current = verify.view(client, points)
                    history.append(dict(stage=stage, refreshes=2, shows=12, duplicates=0, cancelled=int(stage == 'cancel'),
                                        differences=[list(event) for event in current if event not in previous]))
                    previous = current
                readers.append(dict(client=client, zone=zone, versions=versions, history=history))
        cls.reports = []
        for job in cls.jobs:
            source = deepcopy(job['sites'][0]['tour'])
            del source['transfer']['imported'], source['transfer']['reexported']
            cls.reports.append(dict(candidate=source, image='sha256:' + 'c' * 64, readers=deepcopy(readers)))
        mock = patch.object(verify, 'reference', return_value=refs)
        mock.start()
        cls.addClassCleanup(mock.stop)

    def test_requires_matching_upgrade_jobs_and_runtimes(self):
        verify.verify(self.matrix, self.reports)
        for key in ('duplicate', 'baseline', 'php', 'wordpress', 'routes', 'misplaced'):
            matrix = deepcopy(self.matrix)
            single, network = next(job['sites'] for job in matrix['results'] if 'sites' in job)
            if key == 'duplicate':
                matrix['results'].append(self.jobs[0])
            elif key == 'baseline':
                matrix['baseline'] = dict(version='0.0.0')
            elif key == 'routes':
                network['subscriptionRoutes']['filtered'] = 1
            elif key == 'misplaced':
                network['tour'] = single['tour']
            else:
                single[key] = '0.0.0'
            with self.subTest(field=key), self.assertRaises((ValueError, RuntimeError)):
                verify.verify(matrix, self.reports)

    def test_rejects_missing_or_changed_display_evidence(self):
        for key in ('time', 'duplicate', 'sha256', 'image', 'versions', 'omission', 'extra', 'shows', 'refreshes'):
            reports = deepcopy(self.reports)
            report = reports[0]
            reader = report['readers'][0]
            if key == 'time':
                reader['history'][0]['differences'][0][1] = 'wrong start'
            elif key == 'duplicate':
                report['readers'][1] = reader
            elif key == 'sha256':
                report['candidate']['sha256'] = 'f' * 64
            elif key == 'image':
                report['image'] = 'sha256:' + 'd' * 64
            elif key == 'versions':
                reader['versions'] = {}
            elif key == 'omission':
                reader['history'].pop()
            elif key == 'extra':
                reader['unrecognized'] = 'unexpected'
            else:
                reader['history'][0][key] = True
            with self.subTest(field=key), self.assertRaises(RuntimeError):
                verify.verify(self.matrix, reports)
