"""An installed publication journey and both live profiles must agree with the reviewed build."""
from copy import deepcopy
import sys
import unittest
from unittest.mock import patch

import matrix
import release
from test_release import passing_report

sys.path.insert(0, str(release.ROOT / 'tests/compat/calendar'))
from reader import display, view
from verify_publication import reference, verify
import verify_reference


def readers():
    profiles = []
    for zone in ('America/Los_Angeles', 'Pacific/Auckland'):
        for name in ('khal', 'Thunderbird'):
            versions = dict(thunderbird='1.0') if name == 'Thunderbird' else dict(vdirsyncer='1', khal='1', icalendar='1')
            previous, history = [], []
            for stage, rows in reference().items():
                current = view(name, display([dict(row, sequence=0) for row in rows], zone))
                history.append(dict(stage=stage, refreshes=2, shows=len(current), duplicates=0,
                                    cancelled=int(stage == 'cancel'),
                                    differences=[list(event) for event in current if event not in previous]))
                previous = current
            profiles.append(dict(zone=zone, client=name, versions=versions, history=history))
    return profiles


class PublicationProofTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        major, minor, fix = release.number(release.baseline()['version'])
        with patch.object(release, 'version', return_value=f'{major}.{minor}.{fix + 1}'):
            cls.report = passing_report('a' * 40, 'b' * 64, 'c' * 64)
        cls.report['purpose'] = 'rehearsal'
        cls.reports = [dict(candidate=deepcopy(job['publication_tour']), image='sha256:' + 'd' * 64, readers=readers())
                       for job in cls.report['results'] if job['name'].startswith('publication-')]

    def test_exact_profile_and_event_counts(self):
        verify(self.report, self.reports)
        steps = [s for item in self.reports for reader in item['readers'] for s in reader['history']]
        self.assertEqual(sum(s['refreshes'] for s in steps), 160)
        self.assertEqual(sum(s['refreshes'] * s['shows'] for s in steps), 2080)
        self.assertEqual([len(s['differences']) for s in steps[:10]], [1, 0, 0, 0, 0, 0, 30, 0, 1, 1])

    def test_reference_set_requires_every_mode_route_and_revision(self):
        profiles = []
        for wp in matrix.FLOOR.values():
            identity = dict(wordpress=wp, commit=self.report['commit'], target=self.report['version'],
                            sha256=self.report['sha256'], manifest_sha256=self.report['manifest_sha256'])
            for mode in ('native', 'js'):
                for route in ('regular', 'all', 'filtered', 'stable'):
                    profiles.append(dict(candidate=identity.copy(), mode=mode, route=route,
                                         history=verify_reference.history()))
        checked = verify_reference.verify(self.report, profiles)
        self.assertEqual(len(checked), 16)
        self.assertEqual([sum(step['sequences']) for step in checked[0]['history']], [0, 3, 6, 10])
        for mutate in (
            lambda p: p.pop(), lambda p: p.append(p[0]), lambda p: p.__setitem__(1, p[0]),
            lambda p: p[0]['candidate'].update(commit='2' * 40),
            lambda p: p[1]['candidate'].update(sha256='3' * 64),
            lambda p: p[2]['candidate'].update(manifest_sha256='4' * 64),
            lambda p: p[3]['history'][1].update(untimed=True),
            lambda p: p[4]['history'][3]['sequences'].__setitem__(-1, 4),
            lambda p: p[5].update(url='unexpected'),
        ):
            reports = deepcopy(checked)
            mutate(reports)
            with self.subTest(mutation=mutate.__code__.co_firstlineno), self.assertRaisesRegex(RuntimeError, 'Vienna'):
                verify_reference.verify(self.report, reports)

    def test_require_the_installed_journey_on_each_line(self):
        for wp in matrix.FLOOR.values():
            for field in ('publication_browser', 'wordpress', 'php', 'sha256', 'manifest_sha256', 'publication_tour'):
                report = deepcopy(self.report)
                job = next(item for item in report['results'] if item['name'] == 'publication-' + wp)
                del job[field]
                with self.subTest(wp=wp, field=field), self.assertRaisesRegex(ValueError, 'publication'):
                    verify(report, self.reports)

    def test_reject_incomplete_or_inconsistent_server_results_even_when_copied_to_readers(self):
        for mutate in (
            lambda p: p.update(commit='0' * 40), lambda p: p.update(target='0.0.0'),
            lambda p: p.update(sha256='0' * 64), lambda p: p.update(manifest_sha256='0' * 64),
            lambda p: p.update(deadline=p['deadline'] + 1), lambda p: p.update(imported=29),
            lambda p: p.update(previewed=30.0), lambda p: p.update(scheduled=0),
            lambda p: p['history'].pop(), lambda p: p['history'].reverse(),
            lambda p: p['history'][0].update(shows=True), lambda p: p['history'][2].update(changes=1),
            lambda p: p['history'][5].update(shows=31), lambda p: p['history'][5].update(downloads=32),
            lambda p: p['history'][6].update(clock=p['deadline'] - 1), lambda p: p['history'][6].update(shows=30),
            lambda p: p['history'][8].update(changes=2), lambda p: p['history'][9].update(cancelled=0),
        ):
            report, observations = deepcopy(self.report), deepcopy(self.reports)
            proof = next(row['publication_tour'] for row in report['results'] if row['name'].startswith('publication-'))
            mutate(proof)
            observations[0]['candidate'] = proof
            with self.subTest(mutation=mutate.__code__.co_firstlineno), self.assertRaisesRegex(ValueError, 'publication'):
                verify(report, observations)

    def test_reject_mixed_builds_failed_jobs_and_missing_profiles(self):
        for mutate in (
            lambda reports: reports.pop(), lambda reports: reports.append(reports[0]),
            lambda reports: reports.__setitem__(1, reports[0]),
            lambda reports: reports[0]['candidate'].update(commit='0' * 40),
            lambda reports: reports[0]['candidate'].update(sha256='0' * 64),
            lambda reports: reports[1].update(image='sha256:' + '0' * 64),
            lambda reports: reports[0]['readers'].pop(),
            lambda reports: reports[0]['readers'][0].update(zone='Pacific/Auckland'),
            lambda reports: reports[0]['readers'][1].update(versions={}),
            lambda reports: reports[0].update(url='unexpected'),
        ):
            reports = deepcopy(self.reports)
            mutate(reports)
            with self.subTest(mutation=mutate.__code__.co_firstlineno), self.assertRaises((ValueError, RuntimeError)):
                verify(self.report, reports)
        report = deepcopy(self.report)
        report['results'][0]['status'] = 'FAIL'
        with self.assertRaisesRegex(ValueError, 'failed or stale'):
            verify(report, self.reports)

    def test_reject_the_same_incorrect_display_on_both_sites(self):
        for mutate in (
            lambda h: h[0].update(refreshes=1), lambda h: h[5].update(shows=31),
            lambda h: h[6].update(duplicates=1), lambda h: h[6]['differences'].pop(),
            lambda h: h[8]['differences'][0].__setitem__(1, 'wrong date'),
            lambda h: h[9]['differences'][0].__setitem__(-1, 'CONFIRMED'),
        ):
            reports = deepcopy(self.reports)
            for report in reports:
                mutate(report['readers'][0]['history'])
            with self.subTest(mutation=mutate.__code__.co_firstlineno), self.assertRaisesRegex(RuntimeError, 'displayed'):
                verify(self.report, reports)
