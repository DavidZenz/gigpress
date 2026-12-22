"""Build the exact Git revision twice and qualify the resulting installation archive."""
import argparse
import io
import json
import os
from pathlib import Path
import re
import shutil
import subprocess as sp
import sys
import tempfile
from zipfile import ZipFile

sys.dont_write_bytecode = True
from matrix import ROOT, command, digest, require, run_matrix, validate

REPO = 'DavidZenz/gigpress'


def version():
    source = (ROOT / 'gigpress.php').read_text()
    value = re.search(r'^Version: ([0-9]+\.[0-9]+\.[0-9]+)$', source, re.M).group(1)
    require(f"define('GIGPRESS_VERSION', '{value}')" in source and
            f'Stable tag: {value}' in (ROOT / 'readme.txt').read_text().splitlines() and
            f'Update URI: https://github.com/{REPO}' in source.splitlines(), 'version disagreement')
    return value


def assets(value):
    return [f'gigpress-{value}.{suffix}' for suffix in ('zip', 'manifest.json')]


def verify_package(directory, value):
    archive, manifest = [directory / name for name in assets(value)]
    data = json.loads(manifest.read_text())
    source = (ROOT / 'gigpress.php').read_text().splitlines()
    require(data['schema'] == 1 and data['repository'] == REPO and data['version'] == value
            and data['plugin'] == 'gigpress/gigpress.php' and data['zip'] == archive.name
            and data['bytes'] == archive.stat().st_size and data['sha256'] == digest(archive)
            and f"Requires at least: {data['requires']}" in source
            and f"Requires PHP: {data['requires_php']}" in source, 'manifest mismatch')
    files = {'gigpress.php', 'changelog.txt', 'readme.txt', 'docs/calendar-identity-migration.md'}
    allowed = {'admin': ['php'], 'lib': ['php'], 'output': ['php'], 'templates': ['php'],
               'css': ['css'], 'scripts': ['js'], 'images': ['jpg', 'png', 'gif', 'svg'],
               'langs': ['mo', 'po', 'pot']}
    for path in command(['git', 'ls-files', '-z']).strip('\0').split('\0'):
        if path != 'lib/upgrade.php' and path.rsplit('.', 1)[-1] in allowed.get(path.split('/')[0], []):
            files.add(path)
    require(len(files) == data['files'] and set(data['contents']) == files, 'manifest file inventory')
    with ZipFile(archive) as package:
        require(sorted(package.namelist()) == sorted('gigpress/' + f for f in files), 'ZIP file inventory')
        for path in files:
            require(package.read('gigpress/' + path) == (ROOT / path).read_bytes() and
                    digest(ROOT / path) == data['contents'][path], 'content mismatch ' + path)
    return data['sha256']


def build(output, commit, value):
    for attempt in range(2):
        with tempfile.TemporaryDirectory(prefix='gigpress-build-') as tmp:
            snapshot = sp.check_output(['git', 'archive', '--format=zip', commit], cwd=ROOT)
            with ZipFile(io.BytesIO(snapshot)) as source:
                source.extractall(tmp)
            sp.run([sys.executable, '-E', 'tools/package-release.py'], cwd=tmp, check=True)
            folder = Path(tmp) / 'dist'
            checksum = verify_package(folder, value)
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


def notes(value):
    log = (ROOT / 'changelog.txt').read_text()
    heading, changes = re.split(r'^= ([0-9.]+) =
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output', type=Path, required=True)
    parser.add_argument('--cache', type=Path, help='Use verified local core archives and cached Docker images')
    parser.add_argument('--jobs', type=int, default=3, choices=range(1, 9))
    args = parser.parse_args()
    commit = revision()
    require(os.environ.get('GITHUB_SHA', commit) == commit, 'wrong checkout')
    value = version()
    require(value == '2.5.0', 'update the upgrade fixture and baseline for the next version')
    output = args.output.resolve()
    output.mkdir(parents=True, exist_ok=False)
    checksum = build(output, commit, value)
    report = run_matrix(output, commit, checksum, args.cache, args.jobs)
    require(revision() == commit and verify_package(output, value) == checksum, 'candidate changed')
    finish(output, commit, value, report)


if __name__ == '__main__':
    main()
 , log, flags=re.M)[1:3]
    require(value == heading and changes.strip(), 'missing current release notes')
    return changes.strip() + '\n'


def review_files(directory, value, commit, report):
    archive, manifest = assets(value)
    checksum = verify_package(directory, value)
    validate(report, commit, checksum)
    lines = [f'# GigPress {value}', '', f'Commit `{commit}`', '',
             f'Passed all {len(report["expected"])} compatibility jobs. Both clean builds agree.',
             f'Full results and runtime identities are in `compatibility.json`.', '',
             '| File | Bytes | SHA-256 |', '| --- | ---: | --- |']
    for name in (archive, manifest):
        path = directory / name
        lines.append(f'| {name} | {path.stat().st_size} | `{digest(path)}` |')
    lines += ['', '## Upgrade evidence', '',
              'Installed files, show data, settings, pending import, activation and both calendar ID sets matched.',
              '', '| WordPress | PHP | Site | Candidate upload | Synthetic retry | Calendar IDs |',
              '| --- | --- | --- | --- | --- | ---: |']
    for row in report['results']:
        for site in row.get('sites', []):
            lines.append('| {wordpress} | {php} | {mode} | {manual} | {native} | {calendarIDs} |'.format(**site))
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
    from hashlib import sha256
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
    args = parser.parse_args()
    commit = revision()
    require(os.environ.get('GITHUB_SHA', commit) == commit, 'wrong checkout')
    value = version()
    require(value == '2.5.0', 'update the upgrade fixture and baseline for the next version')
    output = args.output.resolve()
    output.mkdir(parents=True, exist_ok=False)
    checksum = build(output, commit, value)
    report = run_matrix(output, commit, checksum, args.cache, args.jobs)
    require(revision() == commit and verify_package(output, value) == checksum, 'candidate changed')
    print(commit, value, len(report['results']), checksum)


if __name__ == '__main__':
    main()
