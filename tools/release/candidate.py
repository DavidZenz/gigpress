"""Build the exact Git revision twice and qualify the resulting installation archive."""
import argparse
import io
import json
import os
from pathlib import Path
from hashlib import sha256
import shutil
import subprocess as sp
import sys
import tempfile
from zipfile import ZipFile

sys.dont_write_bytecode = True
from matrix import ROOT, command, digest, require, run_matrix, validate

import release
from release import REPO, assets, notes, version


def verify_package(directory, value, overrides=None):
    data = release.verify_pair(directory, value)
    files = {'gigpress.php', 'changelog.txt', 'readme.txt', 'docs/calendar-identity-migration.md',
             'blocks/shows/block.json', 'blocks/shows/editor.js', 'blocks/shows/editor.css'}
    allowed = {'admin': ['php'], 'lib': ['php'], 'output': ['php'], 'templates': ['php'],
               'css': ['css'], 'scripts': ['js'], 'images': ['jpg', 'png', 'gif', 'svg'],
               'langs': ['mo', 'po', 'pot']}
    for path in command(['git', 'ls-files', '-z']).strip('\0').split('\0'):
        if path != 'lib/upgrade.php' and path.rsplit('.', 1)[-1] in allowed.get(path.split('/')[0], []):
            files.add(path)
    require(len(files) == data['files'] and set(data['contents']) == files, 'manifest file inventory')
    for path in files:
        expected = sha256(overrides[path]).hexdigest() if overrides and path in overrides else digest(ROOT / path)
        require(data['contents'][path] == expected, 'source mismatch ' + path)
    return data['sha256']


def build(output, commit, value, overrides=None):
    for attempt in range(2):
        with tempfile.TemporaryDirectory(prefix='gigpress-build-') as tmp:
            snapshot = sp.check_output(['git', 'archive', '--format=zip', commit], cwd=ROOT)
            with ZipFile(io.BytesIO(snapshot)) as source:
                source.extractall(tmp)
            for name, body in (overrides or {}).items():
                (Path(tmp) / name).write_bytes(body)
            require(version(Path(tmp)) == value, 'build version mismatch')
            sp.run([sys.executable, '-E', 'tools/package-release.py'], cwd=tmp, check=True)
            folder = Path(tmp) / 'dist'
            checksum = verify_package(folder, value, overrides)
            for name in assets(value):
                if attempt:
                    require((output / name).read_bytes() == (folder / name).read_bytes(),
                            'builds disagree on ' + name)
                else:
                    shutil.copyfile(folder / name, output / name)
    return checksum


def revision():
    require(not command(['git', 'status', '--porcelain', '--untracked-files=all']), 'use a clean checkout')
    return command(['git', 'rev-parse', 'HEAD'])


def review_files(directory, value, commit, report):
    archive, manifest = assets(value)
    checksum = verify_package(directory, value)
    validate(report, commit, checksum, digest(directory / manifest))
    lines = [f'# GigPress {value}', '', f'Commit `{commit}`', '',
             f"Published baseline `{report['baseline']['version']}`", '',
             f'Passed all {len(report["expected"])} compatibility jobs. Both clean builds agree.',
             f'Full results and runtime identities are in `compatibility.json`.', '',
             '| File | Bytes | SHA-256 |', '| --- | ---: | --- |']
    for name in (archive, manifest):
        path = directory / name
        lines.append(f'| {name} | {path.stat().st_size} | `{digest(path)}` |')
    lines += ['', '## Upgrade evidence', '',
              'Installed files, show data, settings, pending import, activation and both calendar ID sets matched.',
              'The saved CSV mapping, calendar and listing presets, Shows preferences, published listings and theme '
              'override worked after the rejected ZIP and the successful retry.',
              '', '| WordPress | PHP | Site | Manual upload | Native update after retry | Calendar IDs |',
              '| --- | --- | --- | --- | --- | ---: |']
    for row in report['results']:
        for site in row.get('sites', []):
            lines.append('| {wordpress} | {php} | {mode} | {manual} | {native} | {calendarIDs} |'.format(**site))
    lines += ['', '## Scheduled tour at the origin', '',
              'At 07:59:59 UTC on July 2, 2027, only the public control was visible. At 08:00:00 UTC, '
              'the next request included all 30 tour dates with WP-Cron disabled.', '',
              '| WordPress | Imported | Previewed | Scheduled | Before | At deadline | After move and cancellation |',
              '| --- | ---: | ---: | ---: | ---: | ---: | ---: |']
    for row in report['results']:
        if row['name'].startswith('publication-'):
            tour = row['publication_tour']
            counts = {step['stage']: step['shows'] for step in tour['history']}
            lines.append('| {wordpress} | {imported} | {previewed} | {scheduled} | {before} | {due} | {cancel} |'
                         .format(**tour, **counts))
    lines += ['', '## Ticket sales at the origin', '',
              'Each stage checked ticket destinations, public offers, RSS, four subscriptions and individual downloads.',
              '', '| WordPress | Stages | Presales at 22:00 UTC | In gap | General sale | Open after close | Downloads |',
              '| --- | ---: | ---: | ---: | ---: | ---: | ---: |']
    for row in report['results']:
        if row['name'].startswith('publication-'):
            tour = row['ticket_tour']
            stages = {step['stage']: step for step in tour['history']}
            lines.append(f"| {tour['wordpress']} | {len(stages)} | {stages['new-york']['presale']} | "
                         f"{stages['gap']['gap']} | {stages['general']['general']} | "
                         f"{stages['close']['general'] + stages['close']['presale']} | "
                         f"{sum(step['downloads'] for step in stages.values())} |")
    lines += ['', 'Legacy ticket contacts and the private draft and scheduled date survived rejection and retry.',
              'All four upgrade paths kept 26 published shows. Confirming both outstanding CSV reviews '
              'added two private drafts per site. The original subscriptions remained unchanged.',
              'Review local khal and Thunderbird observations separately. This workflow checks the origin only.']
    changes = notes(value)
    lines += ['', '## Release notes', '', changes, '## Before approving', '',
              'Check the master commit and both hashes. Confirm immutable releases are still enabled.',
              'Approve only this run in the release environment.', '']
    return {'REVIEW.md': '\n'.join(lines), 'notes.md': changes}


def bundle_digest(directory, commit, value):
    report = json.loads((directory / 'compatibility.json').read_text())
    review = review_files(directory, value, commit, report)
    for name, body in review.items():
        require((directory / name).read_bytes() == body.encode(), 'review changed ' + name)
    names = sorted(assets(value) + list(review) + ['compatibility.json'])
    require(sorted(p.name for p in directory.iterdir()) == names, 'unexpected bundle contents')
    return sha256(json.dumps({f: digest(directory / f) for f in names}, sort_keys=True).encode()).hexdigest()


def finish(output, commit, value, report):
    review = review_files(output, value, commit, report)
    for name, content in review.items():
        (output / name).write_text(content)
    fingerprint = bundle_digest(output, commit, value)
    if os.environ.get('GITHUB_STEP_SUMMARY'):
        with open(os.environ['GITHUB_STEP_SUMMARY'], 'a') as summary:
            summary.write(review['REVIEW.md'] + f'\nReview bundle SHA-256 `{fingerprint}`\n')
        with open(os.environ['GITHUB_OUTPUT'], 'a') as outputs:
            print('fingerprint=' + fingerprint, file=outputs)
    print(review['REVIEW.md'])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--cache', type=Path, help='Use verified local core archives and cached Docker images')
    parser.add_argument('--jobs', type=int, default=3, choices=range(1, 9))
    parser.add_argument('--rehearse', metavar='VERSION', help='Exercise a synthetic future version without approval outputs')
    args = parser.parse_args()
    commit = revision()
    require(os.environ.get('GITHUB_SHA', commit) == commit, 'wrong checkout')
    release.check_download_link()
    value = args.rehearse if args.rehearse is not None else version()
    release.check_target(value)
    overrides = release.rehearsal_files(value) if args.rehearse else None
    output = args.output.resolve()
    output.mkdir(parents=True, exist_ok=False)
    checksum = build(output, commit, value, overrides)
    report = run_matrix(output, commit, value, checksum, args.cache, args.jobs, rehearsal=args.rehearse)
    require(revision() == commit and verify_package(output, value, overrides) == checksum, 'candidate changed')
    if args.rehearse:
        print(f"REHEARSAL ONLY: {value} passed {len(report['results'])} jobs. No publication bundle created.")
        return
    finish(output, commit, value, report)


if __name__ == '__main__':
    main()
