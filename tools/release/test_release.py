"""Exercise the actual build, validation and publication code without contacting GitHub."""
from copy import deepcopy
from hashlib import sha256
import json
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch

import candidate
import matrix
import publish
import release
import status


class Rehearsal:
    def __init__(self, commit):
        self.master = commit
        self.approvals = [dict(state='approved', user=dict(id=25434431, login='DavidZenz'),
                               environments=[dict(name='release')])]
        self.refs = []
        self.release = None
        self.uploads = {}
        self.writes = []
        self.bad_digest = self.bad_download = self.interrupt = self.move_tag = False
        self.bad_public = False
        pin = release.baseline()
        tag = pin['version']
        self.baseline = dict(id=0, tag_name=tag, draft=False, prerelease=False, immutable=True,
                             assets=[dict(name=name, state='uploaded', digest='sha256:' + checksum,
                                          browser_download_url=publish.public_url(tag, name))
                                     for name, checksum in zip(release.assets(tag),
                                                              [pin['sha256'], pin['manifest_sha256']])])
        self.run = dict(id=42, event='workflow_dispatch', path='.github/workflows/release.yml',
                        run_attempt=1, head_branch='master', head_sha=commit, status='waiting')
        self.pending = [dict(environment=dict(name='release', id=11), current_user_can_approve=True,
                             reviewers=[dict(type='User', reviewer=dict(login='DavidZenz'))])]

    def api(self, endpoint, method='GET', payload=None, paginate=False):
        if method != 'GET':
            self.writes.append((method, endpoint))
        if endpoint == 'actions/runs/42/approvals':
            return self.approvals
        if endpoint == 'actions/runs/42':
            return self.run
        if endpoint == 'actions/runs/42/jobs':
            return dict(jobs=[dict(name='validate', conclusion='success'),
                              dict(name='publish', status=self.run['status'], conclusion=self.run.get('conclusion'))])
        if endpoint == 'actions/runs/42/pending_deployments':
            return self.pending
        if endpoint == 'actions/runs/42/artifacts':
            return dict(artifacts=[dict(name='reviewed-candidate', id=20, expired=False)])
        if endpoint == 'immutable-releases':
            return dict(enabled=True)
        if endpoint == 'releases/latest':
            return deepcopy(self.release if self.release and not self.release['draft'] else self.baseline)
        if endpoint == 'releases/tags/' + self.baseline['tag_name']:
            return deepcopy(self.baseline)
        if self.release and endpoint == 'releases/tags/' + self.release['tag_name']:
            return deepcopy(self.release)
        if endpoint == 'git/ref/heads/master':
            return dict(object=dict(sha=self.master))
        if endpoint.startswith('git/matching-refs/tags/'):
            return self.refs
        if endpoint == 'git/refs' and method == 'POST':
            self.refs = [dict(ref=payload['ref'], object=dict(type='commit', sha=payload['sha']))]
            return self.refs[0]
        if endpoint == 'releases?per_page=100' and paginate:
            return [self.release] if self.release else []
        if endpoint == 'releases' and method == 'POST':
            self.release = dict(payload, id=1, assets=[], immutable=False)
            return deepcopy(self.release)
        if endpoint == 'releases/1':
            if method == 'PATCH':
                if not self.release['draft'] or len(self.uploads) != 2 or payload['draft'] is not False:
                    raise AssertionError('unsafe publication')
                self.release.update(payload, immutable=True)
            return deepcopy(self.release)
        raise AssertionError(endpoint)

    def upload(self, tag, path):
        if self.interrupt and self.uploads:
            raise ConnectionError('second upload interrupted')
        if not self.release['draft'] or tag != self.release['tag_name']:
            raise AssertionError('wrong upload destination')
        self.writes.append(('upload', path.name))
        key = len(self.uploads) + 1
        data = self.uploads[key] = path.read_bytes()
        checksum = sha256(data).hexdigest() if not self.bad_digest else '0' * 64
        self.release['assets'].append(dict(id=key, name=path.name, digest='sha256:' + checksum,
                                           browser_download_url=publish.public_url(tag, path.name),
                                           state='uploaded', size=len(data)))
        if self.move_tag:
            self.refs[0]['object']['sha'] = 'f' * 40

    def download(self, asset_id):
        return self.uploads[asset_id] + (b'changed' if self.bad_download else b'')

    def public_download(self, tag, name):
        key = next(a['id'] for a in self.release['assets'] if a['name'] == name)
        return self.uploads[key] + (b'changed' if self.bad_public else b'')


def passing_report(commit, checksum, manifest_checksum):
    pin = release.baseline()
    target = release.version()
    pins = {p: dict(php=p + '.1', image='sha256:' + 'a' * 64) for p in ('db', 'menu', '8.2') + matrix.PHP}
    jobs = matrix.inventory()
    rows = []
    for name, (kind, *params) in jobs.items():
        row = dict(commit=commit, name=name, status='PASS')
        if kind == 'lint':
            row['mapping_assertions'] = 61
        if kind in matrix.INSTALLED_BROWSERS:
            row[kind + '_browser'] = True
            if kind == 'publication':
                row['ticket_tour'] = matrix.ticket_expectation(params[0], commit, target, checksum, manifest_checksum)
                row['publication_tour'] = dict(wordpress=params[0], commit=commit, target=target,
                    imported=30, previewed=30, scheduled=30, deadline=1814515200,
                    sha256=checksum, manifest_sha256=manifest_checksum, history=[
                        dict(stage=stage, clock=1814515200 + offset, shows=shows, downloads=downloads,
                             changes=int(stage in ('move', 'cancel')), cancelled=int(stage == 'cancel'))
                        for stage, offset, shows, downloads in matrix.PUBLICATION_STAGES])
            if kind == 'visitor':
                row['show_management_browser'] = True
                row['bulk_editing_browser'] = True
                row['multiple_date_scheduling_browser'] = True
                row['rescheduling_browser'] = True
                row['timezones_browser'] = True
                row['international_tours_browser'] = True
                row['public_timezones_browser'] = True
                row['publication_browser'] = True
                row['draft_management_browser'] = True
                row['scheduled_announcements_browser'] = True
                row['ticket_sales_browser'] = True
                row['presales_browser'] = True
                row['public_tickets_browser'] = True
            row.update(wordpress=params[0], php=pins[params[1]]['php'],
                       sha256=checksum, manifest_sha256=manifest_checksum)
        if kind == 'calendar':
            row['listing_browser'] = True
            row['builder_browser'] = True
        if kind == 'cell' and params[3] == 'all' and params[2] in matrix.BUILDER_CHECKS:
            row['builder_assertions'] = len(matrix.BUILDER_CHECKS[params[2]])
        if kind == 'cell' and params[3] == 'all':
            for workflow, required in matrix.ADMIN_CHECKS.items():
                if params[2] in required:
                    row[workflow] = {case: len(keys) for case, keys in required[params[2]].items()}
        if kind == 'cell' and params[2:4] == ['public-publishing', 'all']:
            row['listing_assertions'] = len(matrix.LISTING_CHECKS) + len(matrix.OVERRIDE_CHECKS)
            row['block_assertions'] = len(matrix.BLOCK_CHECKS) + len(matrix.BLOCK_OVERRIDES)
            row['visitor_assertions'] = len(matrix.VISITOR_CHECKS) + len(matrix.VISITOR_OVERRIDES)
        if kind == 'spreadsheet':
            row['csv'] = dict(sites=3, fields=23, formulas=0, selection_rows=5000,
                              mapped_sha256=matrix.BASELINE['csv_confirmation']['reexport_sha256'],
                              sha256=matrix.BASELINE['csv_confirmation']['reexport_sha256'],
                              timezones=dict(sites=2, fields=24, formulas=0, imported=4, rejected=2,
                                             conflicts=1, unselected=1, sha256=matrix.ZONE_CSV_SHA256,
                                             reexport_sha256=matrix.ZONE_CSV_SHA256))
        if kind in ('cell', 'upgrade'):
            wp, branch = params[:2]
            php = pins[branch]['php']
            if kind == 'cell':
                row.update(wordpress=wp, php=php)
            else:
                row['sites'] = [dict(mode=mode, wordpress=wp, php=php, status='PASS', sha256=checksum,
                                     preserved=True, calendarIDs=52, baseline=pin, manifest_sha256=manifest_checksum,
                                     manual=f"{release.LEGACY['version']} -> {pin['version']}",
                                     csvProfileReused=True, calendarPresetReused=True, listingPresetReused=True,
                                     showPreferencesPreserved=True, publishedListingsPreserved=True,
                                     themeOverridePreserved=True, timezoneUpgradePreserved=True, venueTimezoneWorkflow=True,
                                     publicationWorkflow=True, draftManagement=True, legacyReviewPrivate=True,
                                     reviewFingerprintsPreserved=True, retry=True, unavailable=True, inactive=True,
                                     subscriber='no update action',
                                     native=f"{pin['version']} -> {target}") for mode in ('single', 'network')]
                for site in row['sites']:
                    site['ticketRecovery'] = dict(source=pin['version'], checked=3, legacy=1, draft=1, scheduled=1)
                    site['reviewRecovery'] = dict(source=pin['version'], published=26, private=2, reads=8)
                    site['subscriptionRoutes'] = dict(upcoming=26, all=26, stable=26, filtered=26, distinct=78, reads=24)
                stages = [('baseline', 0), ('upgrade', 0), ('defaults', 0), ('zoned', 9), ('transfer', 0),
                          ('edit', 1), ('editUndo', 1), ('move', 3), ('moveUndo', 3), ('cancel', 1), ('cancelUndo', 1)]
                row['sites'][0]['tour'] = dict(
                    source=pin['version'], target=target, wordpress=wp, php=php, year=2027, shows=12,
                    sha256=checksum, manifest_sha256=manifest_checksum,
                    history=[dict(stage=s, changes=n, cancelled=int(s == 'cancel')) for s, n in stages],
                    transfer=dict(columns=24, existing=12, imported=12, reexported=True,
                                  sha256='6cc6de4c4c4ab05b12dcace9c2f0995fd45c3c84468ce2c3ff8d1429b46f656e'))
        rows.append(row)
    return dict(commit=commit, version=target, builds=2, sha256=checksum, status='PASS', purpose='release',
                baseline=pin, manifest_sha256=manifest_checksum,
                archives=matrix.BASELINE['wordpress_archives_sha256'],
                expected=list(jobs), failed=[], missing=[], pins=pins, results=rows)


class FixtureTest(unittest.TestCase):
    def test_partial_run_cannot_produce_a_release_report(self):
        pins = {k: {'image': 'unused'} for k in ('8.2', '8.3', 'db', 'menu')}
        with tempfile.TemporaryDirectory() as output, patch.object(matrix, 'resolve', return_value=pins), \
                patch.object(matrix, 'execute', return_value={}) as run:
            matrix.run_matrix(Path(output), 'test', None, None, None, 2, fixtures_only=True)
            self.assertEqual(run.call_count, 10)
            report = json.loads((Path(output) / 'compatibility.json').read_text())
            self.assertEqual(report['status'], 'FAIL')
            self.assertTrue(all(r['status'] == 'PASS' for r in report['results']))
            with self.assertRaises(ValueError):
                matrix.validate(report, 'test', None, None)

    def test_browser_failure_fails_the_linux_fixture_job(self):
        def fail_browser(args, *_):
            if args[0] in ('calendar', 'visitor', 'publication'):
                raise ValueError('browser failure')
            return {}

        pins = {k: {'image': 'unused'} for k in ('8.2', '8.3', 'db', 'menu')}
        with tempfile.TemporaryDirectory() as output, patch.object(matrix, 'resolve', return_value=pins), \
                patch.object(matrix, 'execute', side_effect=fail_browser):
            with self.assertRaisesRegex(ValueError, 'fixture checks failed'):
                matrix.run_matrix(Path(output), 'test', None, None, None, 2, fixtures_only=True)
            report = json.loads((Path(output) / 'compatibility.json').read_text())
            self.assertCountEqual(report['failed'], ['calendar-builder', 'visitor-7.0.9', 'visitor-7.1.5',
                                                     'publication-7.0.9', 'publication-7.1.5'])
            self.assertFalse(report['missing'])

    def test_fixture_failure_keeps_browser_cause_before_long_trace(self):
        with tempfile.NamedTemporaryFile() as log:
            log.write(b'page.waitForNavigation: Timeout 180000ms exceeded.\n')
            log.write(b'Error: https://example.invalid/private\n')
            for n in range(10):
                log.write(f'    at submit ({matrix.ROOT}/tests/compat/selection-csv.cjs:{22 + n}:36)\n'.encode())
            log.write(b'    return run(*popenargs, stdout=PIPE, timeout=timeout, check=True,\n')
            log.write(b'    raise CalledProcessError(retcode, process.args,\n')
            detail = matrix.failure_detail(log, subprocess.CalledProcessError(1, ['python3']))
            self.assertIn('page.waitForNavigation: Timeout 180000ms exceeded.', detail)
            self.assertIn('at submit (tests/compat/selection-csv.cjs:22:36)', detail)
            self.assertLessEqual(len(detail.split(' | ')), 6)
            for excluded in (str(matrix.ROOT), 'private', 'popenargs', 'CalledProcessError'):
                self.assertNotIn(excluded, detail)

    def test_missing_browser_diagnostic_hides_executable_path(self):
        with tempfile.NamedTemporaryFile() as log:
            for message in ("Executable doesn't exist at", "Failed to launch chromium because executable doesn't exist at"):
                log.seek(0)
                log.truncate()
                log.write(f"browserType.launch: {message} /private/cache/chromium-app\n".encode())
                log.write(b"    at main (tests/compat/visitor-filters.cjs:329:36)\n")
                detail = matrix.failure_detail(log, subprocess.CalledProcessError(1, ['node']))
                self.assertIn('Playwright Chromium executable not found', detail)
                self.assertIn('visitor-filters.cjs:329:36', detail)
                self.assertNotIn('/private', detail)

    def test_fixture_failure_omits_private_data(self):
        with tempfile.NamedTemporaryFile() as log:
            log.write(b'error: token=private\nerror: /private/session.json\nwarning: unexpected\n')
            log.write(b'failed to start fixture\n')
            detail = matrix.failure_detail(log, subprocess.CalledProcessError(1, ['bash']))
            self.assertIn('failed to start fixture', detail)
            self.assertNotIn('private', detail)


class ReleaseTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        temp = tempfile.TemporaryDirectory()
        cls.addClassCleanup(temp.cleanup)
        cls.folder = Path(temp.name)
        cls.commit = matrix.command(['git', 'rev-parse', 'HEAD'])
        cls.tag = candidate.version()
        cls.checksum = candidate.build(cls.folder, cls.commit, cls.tag)
        # Exercise the publication double before a real version bump, with a fictional prior release.
        if cls.tag == release.baseline()['version']:
            prior = patch.object(release, 'baseline', return_value=dict(release.baseline(), version='2.4.99'))
            prior.start()
            cls.addClassCleanup(prior.stop)
        cls.manifest = release.digest(cls.folder / release.assets(cls.tag)[1])
        cls.report = passing_report(cls.commit, cls.checksum, cls.manifest)
        (cls.folder / 'compatibility.json').write_text(json.dumps(cls.report))
        for name, contents in candidate.review_files(cls.folder, cls.tag, cls.commit, cls.report).items():
            (cls.folder / name).write_text(contents)
        cls.fingerprint = candidate.bundle_digest(cls.folder, cls.commit, cls.tag)

    def setUp(self):
        self.api = Rehearsal(self.commit)
        self.env = dict(GITHUB_REPOSITORY=candidate.REPO, GITHUB_REF='refs/heads/master',
                        GITHUB_EVENT_NAME='workflow_dispatch', GITHUB_SHA=self.commit, GITHUB_RUN_ATTEMPT='1',
                        REQUEST_PUBLISH='true', GITHUB_RUN_ID='42', APPROVED_DIGEST=self.fingerprint)

    def send(self):
        with patch.object(publish, 'revision', return_value=self.commit):
            return publish.publish(self.api, self.folder, self.env)

    def test_review_distinguishes_origin_and_local_clients(self):
        review = (self.folder / 'REVIEW.md').read_text()
        for wp in matrix.FLOOR.values():
            self.assertIn(f'| {wp} | 30 | 30 | 30 | 1 | 31 | 31 |', review)
        self.assertIn('07:59:59 UTC', review)
        self.assertIn('08:00:00 UTC', review)
        self.assertIn('two private drafts per site', review)
        self.assertIn('Review local khal and Thunderbird observations separately', review)

    def test_inventory(self):
        jobs = matrix.inventory()
        self.assertEqual(len(jobs), 131)
        self.assertEqual({name for name, row in jobs.items() if row[0] == 'publication'},
                         {'publication-7.0.9', 'publication-7.1.5'})
        self.assertEqual({name for name, row in jobs.items() if row[0] == 'visitor'},
                         {'visitor-7.0.9', 'visitor-7.1.5'})
        self.assertEqual({name for name, row in jobs.items() if row[0] == 'block'}, {'block-7.0.9', 'block-7.1.5'})
        self.assertEqual(sum(row[0] == 'cell' for row in jobs.values()), 98)
        for wp in ('7.0.7', '7.1.3', '7.0.9', '7.1.5'):
            for branch in matrix.PHP:
                for scenario in ('hardening', 'full-workflows'):
                    self.assertIn(f'{wp}-{branch}-{scenario}', jobs)

    def test_requires_public_listing_evidence(self):
        for key in ('listing_assertions', 'listing_browser'):
            data = deepcopy(self.report)
            del next(row for row in data['results'] if key in row)[key]
            with self.subTest(key=key), self.assertRaisesRegex(ValueError, 'missing public listing'):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_builder_evidence(self):
        for key in ('builder_assertions', 'builder_browser'):
            data = deepcopy(self.report)
            del next(row for row in data['results'] if key in row)[key]
            with self.subTest(key=key), self.assertRaisesRegex(ValueError, 'missing listing builder'):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_installed_show_management_on_both_lines(self):
        for wp in matrix.FLOOR.values():
            for value in (None, False, 'true', 1):
                data = deepcopy(self.report)
                row = next(r for r in data['results'] if r['name'] == 'visitor-' + wp)
                if value is None:
                    del row['show_management_browser']
                else:
                    row['show_management_browser'] = value
                with self.subTest(wp=wp, value=value), self.assertRaisesRegex(ValueError, 'missing installed Shows'):
                    matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_admin_workflows_require_each_named_check(self):
        self.assertEqual(set(matrix.ADMIN_CHECKS), {'bulk_editing', 'multiple_date_scheduling', 'rescheduling',
                                                    'timezones', 'international_tours', 'public_timezones', 'publication',
                                                    'draft_management', 'scheduled_announcements'})
        for workflow, scenarios in matrix.ADMIN_CHECKS.items():
            error = 'missing ' + workflow.replace('_', ' ') + ' checks'
            for scenario, required in scenarios.items():
                cases = [dict(case=name, checks=dict.fromkeys(keys, True)) for name, keys in required.items()]
                self.assertEqual(matrix.admin_evidence(workflow, scenario, cases), {c: len(k) for c, k in required.items()})
                for case in cases:
                    for key in list(case['checks']):
                        for value in (None, False, 1):
                            if value is None:
                                del case['checks'][key]
                            else:
                                case['checks'][key] = value
                            with self.subTest(key=key, value=value), self.assertRaisesRegex(ValueError, error):
                                matrix.admin_evidence(workflow, scenario, cases)
                        case['checks'][key] = True
                for broken in (cases[:-1], cases + [cases[0]]):
                    with self.assertRaisesRegex(ValueError, error):
                        matrix.admin_evidence(workflow, scenario, broken)

    def test_requires_admin_browsers_on_both_lines(self):
        for wp in matrix.FLOOR.values():
            for workflow in matrix.ADMIN_CHECKS:
                error = 'missing installed ' + workflow.replace('_', ' ')
                for value in (None, False, 'true', 1):
                    data = deepcopy(self.report)
                    row = next(r for r in data['results'] if r['name'] == 'visitor-' + wp)
                    if value is None:
                        del row[workflow + '_browser']
                    else:
                        row[workflow + '_browser'] = value
                    with self.subTest(wp=wp, workflow=workflow, value=value), self.assertRaisesRegex(ValueError, error):
                        matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_admin_evidence_on_both_lines(self):
        for wp in matrix.FLOOR.values():
            for workflow, scenarios in matrix.ADMIN_CHECKS.items():
                error = 'missing ' + workflow.replace('_', ' ') + ' evidence'
                for scenario in scenarios:
                    for change in ('missing', 'count', 'boolean'):
                        data = deepcopy(self.report)
                        row = next(r for r in data['results'] if r['name'] == wp + '-8.3-' + scenario)
                        if change == 'missing':
                            del row[workflow]
                        elif change == 'count':
                            row[workflow][next(iter(row[workflow]))] -= 1
                        else:
                            # True compares equal to a single check in Python.
                            row[workflow][next(reversed(row[workflow]))] = True
                        with self.subTest(wp=wp, workflow=workflow, change=change), self.assertRaisesRegex(ValueError, error):
                            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_visitor_evidence(self):
        for wp in matrix.FLOOR.values():
            for key in ('visitor_browser', 'ticket_sales_browser', 'presales_browser', 'public_tickets_browser', 'wordpress', 'php', 'sha256', 'manifest_sha256'):
                for operation in ('missing', 'changed'):
                    data = deepcopy(self.report)
                    row = next(r for r in data['results'] if r['name'] == 'visitor-' + wp)
                    if operation == 'missing':
                        del row[key]
                    else:
                        row[key] = 'incorrect'
                    with self.subTest(wp=wp, key=key, operation=operation), self.assertRaisesRegex(
                            ValueError, 'missing installed visitor'):
                        matrix.validate(data, self.commit, self.checksum, self.manifest)
        data = deepcopy(self.report)
        del next(r for r in data['results'] if 'visitor_assertions' in r)['visitor_assertions']
        with self.assertRaisesRegex(ValueError, 'missing visitor filter'):
            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_native_block_evidence(self):
        for wp in matrix.FLOOR.values():
            for key in ('block_browser', 'wordpress', 'php', 'sha256', 'manifest_sha256'):
                data = deepcopy(self.report)
                del next(r for r in data['results'] if r['name'] == 'block-' + wp)[key]
                with self.subTest(wp=wp, key=key), self.assertRaisesRegex(ValueError, 'missing installed block'):
                    matrix.validate(data, self.commit, self.checksum, self.manifest)
        data = deepcopy(self.report)
        del next(r for r in data['results'] if 'block_assertions' in r)['block_assertions']
        with self.assertRaisesRegex(ValueError, 'missing native block'):
            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_missing_selection_capacity(self):
        data = deepcopy(self.report)
        del next(r for r in data['results'] if 'csv' in r)['csv']['selection_rows']
        with self.assertRaises(ValueError):
            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_missing_duplicate_failed_and_stale(self):
        for change in ('omit', 'duplicate', 'failed', 'stale', 'upgrade', 'checksum', 'runtime'):
            data = deepcopy(self.report)
            rows = data['results']
            if change == 'omit':
                rows.pop()
            elif change == 'duplicate':
                rows[-1] = rows[0]
            elif change == 'failed':
                rows[1]['status'] = 'FAIL'
            elif change == 'stale':
                rows[1]['commit'] = 'old'
            elif change == 'upgrade':
                next(r for r in rows if 'sites' in r)['sites'].pop()
            elif change == 'checksum':
                next(r for r in rows if 'sites' in r)['sites'][0]['sha256'] = 'old'
            else:
                rows[4]['php'] = '8.2.0'
            with self.subTest(change=change), self.assertRaises(ValueError):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_rejects_rehearsals_and_unrelated_evidence(self):
        for section, key, bad in [
                ('report', 'purpose', 'rehearsal'), ('report', 'version', '99.0.0'),
                ('report', 'baseline', {}), ('report', 'manifest_sha256', 'other'),
                ('site', 'native', 'other'), ('site', 'manual', 'other'), ('site', 'baseline', {}),
                ('site', 'manifest_sha256', 'other'), ('site', 'retry', False),
                ('site', 'csvProfileReused', False), ('site', 'calendarPresetReused', False)]:
            data = deepcopy(self.report)
            site = next(r for r in data['results'] if 'sites' in r)['sites'][0]
            (data if section == 'report' else site)[key] = bad
            with self.subTest(section=section, field=key), self.assertRaises(ValueError):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_upgrade_preferences_and_pages_on_every_site(self):
        for row in self.report['results']:
            for index, site in enumerate(row.get('sites', [])):
                for key in ('csvProfileReused', 'calendarPresetReused', 'listingPresetReused',
                            'showPreferencesPreserved', 'publishedListingsPreserved', 'themeOverridePreserved',
                            'timezoneUpgradePreserved', 'venueTimezoneWorkflow', 'reviewFingerprintsPreserved',
                            'publicationWorkflow', 'draftManagement', 'legacyReviewPrivate'):
                    for value in (None, False, 'true', 1):
                        data = deepcopy(self.report)
                        changed = next(item for item in data['results'] if item['name'] == row['name'])['sites'][index]
                        if value is None:
                            del changed[key]
                        else:
                            changed[key] = value
                        with self.subTest(wp=site['wordpress'], mode=site['mode'], field=key, value=value), \
                                self.assertRaisesRegex(ValueError, 'missing ZIP upgrade evidence'):
                            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_exact_ticket_stages_on_both_installed_sites(self):
        for index, row in enumerate(self.report['results']):
            if not row['name'].startswith('publication-'):
                continue
            proof = row['ticket_tour']
            history = proof['history']
            self.assertEqual(len(history), 22)
            invalid = [None, {}, dict(proof, history=history[:-1]), dict(proof, history=history[::-1]),
                       dict(proof, cronDisabled=1), dict(proof, shows=29)]
            for key in ('sha256', 'manifest_sha256', 'commit', 'wordpress', 'target'):
                invalid.append(dict(proof, **{key: 'stale'}))
            for position, field in [(0, 'clock'), (3, 'presale'), (6, 'changes'), (9, 'cancelled'),
                                    (12, 'soldout'), (17, 'gap'), (19, 'general'), (-1, 'downloads')]:
                changed = deepcopy(proof)
                changed['history'][position][field] = -1
                invalid.append(changed)
            for value in invalid:
                report = deepcopy(self.report)
                if value is None:
                    del report['results'][index]['ticket_tour']
                else:
                    report['results'][index]['ticket_tour'] = value
                with self.subTest(job=row['name']), self.assertRaisesRegex(ValueError, 'ticket journey'):
                    matrix.validate(report, self.commit, self.checksum, self.manifest)

    def test_ticket_recovery_required_on_each_upgrade(self):
        for index, row in enumerate(self.report['results']):
            for number, site in enumerate(row.get('sites', [])):
                proof = site['ticketRecovery']
                for invalid in [None, dict(proof, source='stale'), dict(proof, checked=2), dict(proof, draft=True),
                                dict(proof, scheduled=0), dict(proof, legacy=0)]:
                    report = deepcopy(self.report)
                    changed = report['results'][index]['sites'][number]
                    if invalid is None:
                        del changed['ticketRecovery']
                    else:
                        changed['ticketRecovery'] = invalid
                    with self.subTest(job=row['name'], site=number), self.assertRaisesRegex(ValueError, 'ticket recovery'):
                        matrix.validate(report, self.commit, self.checksum, self.manifest)

    def test_pending_reviews_stay_private_on_all_four_upgrades(self):
        for row in (item for item in self.report['results'] if 'sites' in item):
            for index, site in enumerate(row['sites']):
                expected = site['reviewRecovery']
                for invalid in [None, {}, dict(expected, source='0.0.0'), dict(expected, published=25),
                                dict(expected, private=1), dict(expected, private=2.0), dict(expected, reads=0)]:
                    report = deepcopy(self.report)
                    changed = next(job for job in report['results'] if job['name'] == row['name'])['sites'][index]
                    if invalid is None:
                        del changed['reviewRecovery']
                    else:
                        changed['reviewRecovery'] = invalid
                    with self.subTest(job=row['name'], site=site['mode'], invalid=invalid), \
                            self.assertRaisesRegex(ValueError, 'post-review publication'):
                        matrix.validate(report, self.commit, self.checksum, self.manifest)

    def test_requires_each_calendar_subscription_before_and_after_upgrade(self):
        for row in self.report['results']:
            for index, site in enumerate(row.get('sites', [])):
                routes = site['subscriptionRoutes']
                variants = [None, [], {}, dict(routes, extra=0)]
                for key in routes:
                    variants.append({k: v for k, v in routes.items() if k != key})
                    variants.extend(dict(routes, **{key: v}) for v in (0, str(routes[key]), float(routes[key])))
                for value in variants:
                    data = deepcopy(self.report)
                    changed = next(item for item in data['results'] if item['name'] == row['name'])['sites'][index]
                    if value is None:
                        del changed['subscriptionRoutes']
                    else:
                        changed['subscriptionRoutes'] = value
                    with self.subTest(job=row['name'], site=site['mode'], routes=value), self.assertRaises(ValueError):
                        matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_complete_tour_on_both_wordpress_lines(self):
        for row in (item for item in self.report['results'] if 'sites' in item):
            tour = row['sites'][0]['tour']
            history, transfer = tour['history'], tour['transfer']
            bad = [None, {}, [], dict(tour, extra='unknown'), dict(tour, history=history[:-1]),
                   dict(tour, history=history[::-1]), dict(tour, history=history + history[:1]),
                   dict(tour, history=[history[0]] + history[:-1]), dict(tour, history=None)]
            bad.extend({k: v for k, v in tour.items() if k != key} for key in tour)
            for key, value in (('year', 2028), ('year', 2027.0), ('year', -1), ('year', 99999), ('shows', 12.0),
                               ('source', '2.4.5'), ('target', '2.4.5'), ('wordpress', '7.0.0'), ('php', '8.0.0'),
                               ('sha256', '0' * 64), ('manifest_sha256', '0' * 64)):
                bad.append(dict(tour, **{key: value}))
            for key, value in (('columns', 23), ('imported', 11), ('existing', 12.0), ('reexported', 1),
                               ('sha256', 'abc'), ('sha256', 'a' * 64), ('url', 'unexpected')):
                bad.append(dict(tour, transfer=dict(transfer, **{key: value})))
            for i, stage in enumerate(history):
                for record in (None, {}, dict(stage, changes=bool(stage['changes'])), dict(stage, cancelled=0.0),
                               dict(stage, changes=stage['changes'] + 1), dict(stage, unexpected=True)):
                    bad.append(dict(tour, history=history[:i] + [record] + history[i + 1:]))
            for i, value in enumerate(bad):
                data = deepcopy(self.report)
                changed = next(item for item in data['results'] if item['name'] == row['name'])['sites'][0]
                if value is None:
                    del changed['tour']
                else:
                    changed['tour'] = value
                with self.subTest(job=row['name'], mutation=i), self.assertRaises(ValueError):
                    matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_calendar_transfer_must_match_across_wordpress_lines(self):
        data = deepcopy(self.report)
        tours = [row['sites'][0]['tour'] for row in data['results'] if 'sites' in row]
        self.assertEqual(len(tours), 2)
        # The next matching transition year has its own CSV contents.
        for tour in tours:
            tour['year'] = 2032
            tour['transfer']['sha256'] = 'b' * 64
        matrix.validate(data, self.commit, self.checksum, self.manifest)
        tours[1]['transfer']['sha256'] = 'c' * 64
        with self.assertRaisesRegex(ValueError, 'different tours or CSV files'):
            matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_rejects_an_extra_or_misplaced_tour(self):
        for duplicate in (True, False):
            data = deepcopy(self.report)
            single, network = next(item for item in data['results'] if 'sites' in item)['sites']
            network['tour'] = single['tour']
            if not duplicate:
                del single['tour']
            with self.subTest(duplicate=duplicate), self.assertRaises(ValueError):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_timezone_spreadsheet_evidence(self):
        for key in ('timezones', 'sites', 'fields', 'formulas', 'imported', 'rejected', 'conflicts',
                    'unselected', 'sha256', 'reexport_sha256'):
            for value in (None, True, 'wrong', False, 23):
                data = deepcopy(self.report)
                csv = next(r['csv'] for r in data['results'] if r['name'] == 'spreadsheet-roundtrip')
                target = csv if key == 'timezones' else csv['timezones']
                if value is None:
                    del target[key]
                else:
                    target[key] = value
                with self.subTest(key=key, value=value), self.assertRaisesRegex(ValueError, 'timezone spreadsheet'):
                    matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_requires_custom_csv_evidence(self):
        for job in ('spreadsheet-roundtrip', 'lint-8.3'):
            data = deepcopy(self.report)
            row = next(r for r in data['results'] if r['name'] == job)
            if 'csv' in row:
                row['csv']['mapped_sha256'] = 'mismatched export'
            else:
                del row['mapping_assertions']
            with self.subTest(job=job), self.assertRaises(ValueError):
                matrix.validate(data, self.commit, self.checksum, self.manifest)

    def test_approval_is_specific_to_reviewer_environment_and_run(self):
        for attr, value in [('state', 'rejected'), ('user', dict(id=0, login='someone')),
                            ('environments', [dict(name='test')])]:
            self.api = Rehearsal(self.commit)
            self.api.approvals[0][attr] = value
            with self.assertRaises(ValueError):
                self.send()
            self.assertFalse(self.api.writes)
        self.api.approvals = []
        with self.assertRaises(ValueError):
            self.send()
        self.assertFalse(self.api.writes)

    def test_dispatch_guards(self):
        for key in ('REQUEST_PUBLISH', 'GITHUB_SHA', 'GITHUB_REF', 'GITHUB_RUN_ATTEMPT',
                    'GITHUB_REPOSITORY', 'GITHUB_EVENT_NAME', 'APPROVED_DIGEST'):
            with patch.dict(self.env, {key: '0' * 64}), self.subTest(key=key), self.assertRaises(ValueError):
                self.send()
            self.assertFalse(self.api.writes)

    def test_changed_artifacts_never_create_a_tag(self):
        for file in self.folder.iterdir():
            original = file.read_bytes()
            try:
                file.write_bytes(original + b' ')
                with self.subTest(file=file.name), self.assertRaises(ValueError):
                    self.send()
                self.assertFalse(self.api.writes)
            finally:
                file.write_bytes(original)

    def test_changed_master_and_wrong_tag(self):
        self.api.master = 'old'
        with self.assertRaises(ValueError):
            self.send()
        self.api.master = self.commit
        self.api.refs = [dict(ref='refs/tags/' + self.tag, object=dict(type='commit', sha='old'))]
        with self.assertRaises(ValueError):
            self.send()
        self.assertFalse(self.api.writes)

    def test_moved_tag_during_upload(self):
        self.api.move_tag = True
        with self.assertRaisesRegex(ValueError, 'tag targets'):
            self.send()
        self.assertTrue(self.api.release['draft'])

    def test_digest_mismatch_and_conflicting_draft(self):
        self.api.bad_digest = True
        with self.assertRaisesRegex(ValueError, 'asset mismatch'):
            self.send()
        self.assertTrue(self.api.release['draft'])
        self.api.release['body'] = 'unrelated notes'
        with self.assertRaisesRegex(ValueError, 'metadata'):
            self.send()
        self.assertTrue(self.api.release['draft'])

    def test_resume_and_verify_without_overwrite(self):
        self.api.interrupt = True
        with self.assertRaises(ConnectionError):
            self.send()
        self.assertTrue(self.api.release['draft'])
        self.api.interrupt = False
        url = self.send()
        self.assertTrue(url.endswith('/' + self.tag))
        self.assertTrue(self.api.release['immutable'])
        self.assertEqual(self.send(), url)
        self.assertEqual([x[0] for x in self.api.writes], ['POST', 'POST', 'upload', 'upload', 'PATCH'])
        self.assertEqual(list(self.api.uploads.values()),
                         [(self.folder / name).read_bytes() for name in candidate.assets(self.tag)])

    def test_bad_redownload_is_reported_after_publication(self):
        self.api.bad_download = True
        with self.assertRaisesRegex(ValueError, 'download mismatch'):
            self.send()
        self.assertTrue(self.api.release['immutable'])

    def test_baseline_mismatch_stops_publication(self):
        self.api.baseline['assets'][1]['digest'] = 'sha256:' + '0' * 64
        with self.assertRaisesRegex(ValueError, 'baseline asset'):
            self.send()
        self.assertFalse(self.api.writes)

    def test_intervening_release_leaves_draft_unpublished(self):
        original = self.api.api

        def changed(endpoint, *args, **kwargs):
            if endpoint == 'releases/latest' and self.api.uploads:
                return dict(tag_name='another-release')
            return original(endpoint, *args, **kwargs)

        with patch.object(self.api, 'api', side_effect=changed), self.assertRaisesRegex(ValueError, 'during upload'):
            self.send()
        self.assertTrue(self.api.release['draft'])
        self.assertEqual(len(self.api.uploads), 2)

    def test_public_download_retries_discard_partial_bytes(self):
        interrupted = subprocess.CalledProcessError(18, ['curl'], output=b'incomplete')
        api = publish.GitHub()
        name = release.assets(self.tag)[0]
        with patch.object(subprocess, 'check_output', side_effect=[interrupted, b'complete']) as request, \
                patch.object(publish.time, 'sleep') as sleep:
            self.assertEqual(api.public_download(self.tag, name), b'complete')
            sleep.assert_called_once_with(1)
            self.assertEqual(request.call_count, 2)
        with patch.object(subprocess, 'check_output', side_effect=interrupted) as request, \
                patch.object(publish.time, 'sleep'), self.assertRaises(subprocess.CalledProcessError):
            api.public_download(self.tag, name)
        self.assertEqual(request.call_count, 5)

    def test_public_readback_and_latest(self):
        self.api.bad_public = True
        with self.assertRaisesRegex(ValueError, 'public download mismatch'):
            self.send()
        self.assertTrue(self.api.release['immutable'])
        self.api.bad_public = False
        writes = list(self.api.writes)
        original = self.api.api
        def delayed(endpoint, *args, **kwargs):
            return self.api.baseline if endpoint == 'releases/latest' else original(endpoint, *args, **kwargs)
        with patch.object(self.api, 'api', side_effect=delayed), patch.object(publish.time, 'sleep'), \
                self.assertRaisesRegex(ValueError, 'not latest'):
            self.send()
        self.assertEqual(self.api.writes, writes)

    @patch('builtins.print')
    def test_status_is_read_only_and_run_specific(self, output):
        def inspect():
            with patch.object(candidate, 'revision', return_value=self.commit):
                status.inspect_run(self.api, 42, self.folder)

        approved = self.api.approvals
        self.api.approvals = []
        inspect()
        self.assertIn('release environment 11', output.call_args.args[0])
        for field, value in [('head_sha', 'other'), ('run_attempt', 2), ('path', 'other.yml')]:
            with patch.dict(self.api.run, {field: value}), self.assertRaises(ValueError):
                inspect()
        with patch.dict(self.api.pending[0], current_user_can_approve=False), self.assertRaises(ValueError):
            inspect()
        with patch.dict(self.api.pending[0], reviewers=[]), self.assertRaisesRegex(ValueError, 'reviewer'):
            inspect()
        with patch.dict(self.api.baseline['assets'][0], digest='wrong'), self.assertRaisesRegex(ValueError, 'baseline'):
            inspect()
        self.assertFalse(self.api.writes)
        self.api.approvals = approved
        self.api.run.update(status='in_progress')
        inspect()
        self.assertIn('Approval recorded', output.call_args.args[0])
        self.assertFalse(self.api.writes)
        self.send()
        self.api.run.update(status='completed', conclusion='success')
        writes = list(self.api.writes)
        inspect()
        self.assertIn('Published.', output.call_args.args[0])
        with patch.dict(self.api.run, conclusion='failure'), self.assertRaisesRegex(ValueError, 'did not complete'):
            inspect()
        self.assertEqual(self.api.writes, writes)
