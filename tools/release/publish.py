"""Publish only the reviewed files from a successful GitHub Actions dispatch."""
import json
import os
from pathlib import Path
import re
import subprocess as sp
import sys
import time

sys.dont_write_bytecode = True
import release
from candidate import REPO, assets, bundle_digest, revision, version
from matrix import digest, require


class GitHub:
    """All authenticated traffic goes through the runner's GitHub CLI."""

    def api(self, endpoint, method='GET', payload=None, paginate=False):
        cmd = ['gh', 'api', '--method', method, f'repos/{REPO}/{endpoint}']
        if payload is not None:
            cmd += ['--input', '-']
        if paginate:
            cmd += ['--paginate', '--slurp']
        result = json.loads(sp.check_output(cmd, text=True, input=json.dumps(payload) if payload else None))
        return [item for page in result for item in page] if paginate else result

    def upload(self, tag, path):
        # Never pass --clobber. A changed draft must be investigated.
        sp.run(['gh', 'release', 'upload', tag, str(path), '--repo', REPO], check=True)

    def download(self, asset_id):
        return sp.check_output(['gh', 'api', f'repos/{REPO}/releases/assets/{int(asset_id)}',
                                '-H', 'Accept: application/octet-stream'])

    def public_download(self, tag, name):
        # A freshly published asset can briefly return a cached 404 at its public URL.
        # Use a new stdout pipe per attempt so a partial response never prefixes the retry.
        cmd = ['curl', '--disable', '-fsSL', '--proto', '=https', '--max-time', '30',
               '-H', 'Cache-Control: no-cache', public_url(tag, name)]
        for delay in (1, 2, 4, 8):
            try:
                return sp.check_output(cmd)
            except sp.CalledProcessError:
                time.sleep(delay)
        return sp.check_output(cmd)


def public_url(tag, name):
    return f'https://github.com/{REPO}/releases/download/{tag}/{name}'


def check_approval(reviews):
    selected = [r for r in reviews if any(e['name'] == 'release' for e in r['environments'])]
    require(len(selected) == 1 and selected[0]['state'] == 'approved'
            and selected[0]['user']['id'] == 25434431 and selected[0]['user']['login'] == 'DavidZenz',
            'missing explicit release approval from DavidZenz')


def approved(api, env, commit):
    require(env['GITHUB_REPOSITORY'] == REPO and env['GITHUB_REF'] == 'refs/heads/master'
            and env['GITHUB_EVENT_NAME'] == 'workflow_dispatch' and env['GITHUB_SHA'] == commit
            and env['GITHUB_RUN_ATTEMPT'] == '1' and env['REQUEST_PUBLISH'] == 'true',
            'expected a fresh manual publication request from master')
    check_approval(api.api(f"actions/runs/{int(env['GITHUB_RUN_ID'])}/approvals"))


def check_refs(api, tag, commit, allow_missing=False):
    require(api.api('git/ref/heads/master')['object']['sha'] == commit, 'master moved')
    ref = 'refs/tags/' + tag
    matches = [r['object'] for r in api.api('git/matching-refs/tags/' + tag) if r['ref'] == ref]
    if not matches and allow_missing:
        return False
    require(len(matches) == 1, 'release tag missing')
    target = matches[0]
    if target['type'] == 'tag':
        target = api.api('git/tags/' + target['sha'])['object']
    require(target['type'] == 'commit' and target['sha'] == commit, 'tag targets another commit')
    return True


def check_release(release, tag, notes, files, partial=False):
    require(release['tag_name'] == tag and release['name'] == 'GigPress ' + tag and
            release['body'].strip() == notes.strip() and release['prerelease'] is False,
            'unexpected release metadata')
    uploaded = {}
    for asset in release['assets']:
        name = asset['name']
        require(name in files and name not in uploaded, 'unexpected or duplicate asset')
        require(asset['state'] == 'uploaded' and asset['size'] == files[name].stat().st_size
                and asset['digest'] == 'sha256:' + digest(files[name]), 'asset mismatch ' + name)
        uploaded[name] = asset['id']
    require(partial or uploaded.keys() == files.keys(), 'missing asset')
    return uploaded


def check_baseline(api):
    pin = release.baseline()
    tag = pin['version']
    record = api.api('releases/tags/' + tag)
    require(record['tag_name'] == tag and record['draft'] is False and record['prerelease'] is False
            and record['immutable'] is True, 'expected immutable published baseline')
    expected = dict(zip(assets(tag), [pin['sha256'], pin['manifest_sha256']]))
    require(len(record['assets']) == len(expected), 'baseline asset count')
    for item in record['assets']:
        name = item['name']
        require(name in expected and item['state'] == 'uploaded'
                and item['digest'] == 'sha256:' + expected[name]
                and item['browser_download_url'] == public_url(tag, name), 'unexpected baseline asset ' + name)
        del expected[name]
    return tag


def verify_live(api, record, tag, commit, notes, files):
    require(record['draft'] is False and record['immutable'] is True, 'expected immutable published release')
    uploaded = check_release(record, tag, notes, files)
    check_refs(api, tag, commit)
    for delay in (0, 2, 4, 8, 16):
        if delay:
            time.sleep(delay)
        latest = api.api('releases/latest')
        if latest['id'] == record['id']:
            break
    require(latest['id'] == record['id'] and latest['tag_name'] == tag, 'published release is not latest')
    require(latest['draft'] is False and latest['immutable'] is True
            and check_release(latest, tag, notes, files) == uploaded, 'latest release differs')
    for asset in latest['assets']:
        name = asset['name']
        require(asset['browser_download_url'] == public_url(tag, name), 'unexpected download URL ' + name)
        expected = files[name].read_bytes()
        require(api.download(uploaded[name]) == expected, 'download mismatch ' + name)
        require(api.public_download(tag, name) == expected, 'public download mismatch ' + name)


def publish(api, directory, env):
    commit = revision()
    tag = version()
    approved(api, env, commit)

    def unchanged():
        require(re.fullmatch('[a-f0-9]{64}', env['APPROVED_DIGEST']) and
                bundle_digest(directory, commit, tag) == env['APPROVED_DIGEST'], 'approved bundle changed')

    unchanged()
    files = {name: directory / name for name in assets(tag)}
    notes = (directory / 'notes.md').read_text()
    tagged = check_refs(api, tag, commit, allow_missing=True)
    matches = [r for r in api.api('releases?per_page=100', paginate=True) if r['tag_name'] == tag]
    require(len(matches) <= 1, 'multiple releases for tag')
    if not matches or matches[0]['draft']:
        previous = check_baseline(api)
        require(api.api('releases/latest')['tag_name'] == previous, 'published baseline moved')
    if matches:
        release = matches[0]
        require(tagged, 'existing release without its tag')
    else:
        if not tagged:
            api.api('git/refs', 'POST', dict(ref='refs/tags/' + tag, sha=commit))
        check_refs(api, tag, commit)
        release = api.api('releases', 'POST', dict(tag_name=tag, target_commitish=commit,
                          name='GigPress ' + tag, body=notes, draft=True, prerelease=False))
        require(release['draft'] is True, 'expected a draft')
    endpoint = 'releases/' + str(int(release['id']))
    if release['draft']:
        present = check_release(release, tag, notes, files, partial=True)
        for name, path in files.items():
            if name not in present:
                api.upload(tag, path)
        staged = api.api(endpoint)
        require(staged['draft'] is True, 'draft changed')
        check_release(staged, tag, notes, files)
        unchanged()
        check_refs(api, tag, commit)
        require(api.api('releases/latest')['tag_name'] == previous, 'published baseline moved during upload')
        api.api(endpoint, 'PATCH', dict(draft=False, make_latest='true'))

    # The same path verifies a prior successful publication after a network interruption.
    live = api.api(endpoint)
    verify_live(api, live, tag, commit, notes, files)
    unchanged()
    return f'https://github.com/{REPO}/releases/tag/{tag}'


if __name__ == '__main__':
    print(publish(GitHub(), Path(sys.argv[1]), os.environ))
