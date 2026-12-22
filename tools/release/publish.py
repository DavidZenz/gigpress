"""Publish only the reviewed files from a successful GitHub Actions dispatch."""
import json
import os
from pathlib import Path
import re
import subprocess as sp
import sys

sys.dont_write_bytecode = True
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


def approved(api, env, commit):
    require(env['GITHUB_REPOSITORY'] == REPO and env['GITHUB_REF'] == 'refs/heads/master'
            and env['GITHUB_EVENT_NAME'] == 'workflow_dispatch' and env['GITHUB_SHA'] == commit
            and env['GITHUB_RUN_ATTEMPT'] == '1' and env['REQUEST_PUBLISH'] == 'true',
            'expected a fresh manual publication request from master')
    reviews = api.api(f"actions/runs/{int(env['GITHUB_RUN_ID'])}/approvals")
    release = [r for r in reviews if any(e['name'] == 'release' for e in r['environments'])]
    require(len(release) == 1 and release[0]['state'] == 'approved'
            and release[0]['user']['id'] == 25434431 and release[0]['user']['login'] == 'DavidZenz',
            'missing explicit release approval from DavidZenz')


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
        api.api(endpoint, 'PATCH', dict(draft=False, make_latest='true'))

    # The same path verifies a prior successful publication after a network interruption.
    live = api.api(endpoint)
    require(live['draft'] is False and live['immutable'] is True, 'expected immutable published release')
    uploaded = check_release(live, tag, notes, files)
    check_refs(api, tag, commit)
    for name, asset_id in uploaded.items():
        require(api.download(asset_id) == files[name].read_bytes(), 'download mismatch ' + name)
    unchanged()
    return f'https://github.com/{REPO}/releases/tag/{tag}'


if __name__ == '__main__':
    print(publish(GitHub(), Path(sys.argv[1]), os.environ))
