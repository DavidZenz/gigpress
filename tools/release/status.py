"""Read-only checks for the pinned baseline or a specific GitHub Actions release run."""
import argparse
from pathlib import Path
import sys

sys.dont_write_bytecode = True
import candidate
import publish
import release
from release import require


def check_latest(api):
    previous = publish.check_baseline(api)
    latest = api.api('releases/latest')['tag_name']
    # A fresh dispatch can also reverify an interrupted, already live publication.
    require(latest in (previous, release.version()), 'latest release differs from configured baseline')
    print(f'Confirmed pinned release {previous}. Latest stable release {latest}.')


def inspect_run(api, run_id, directory):
    commit = candidate.revision()
    tag = release.version()
    path = f'actions/runs/{int(run_id)}'
    run = api.api(path)
    require(run['id'] == run_id and run['path'] == '.github/workflows/release.yml'
            and run['event'] == 'workflow_dispatch' and run['run_attempt'] == 1
            and run['head_branch'] == 'master' and run['head_sha'] == commit, 'wrong run or checkout')
    require(api.api('git/ref/heads/master')['object']['sha'] == commit, 'master moved')
    require(api.api('immutable-releases')['enabled'] is True, 'immutable releases disabled')
    jobs = api.api(path + '/jobs')['jobs']
    validation = [j for j in jobs if j['name'] == 'validate']
    publication = [j for j in jobs if j['name'] == 'publish']
    require(len(validation) == 1 and validation[0]['conclusion'] == 'success', 'validation has not passed')
    require(len(publication) == 1, 'missing publication job')
    fingerprint = candidate.bundle_digest(directory, commit, tag)
    print(f'Run {run_id} · GigPress {tag} · {commit}\nReview bundle SHA-256 {fingerprint}')
    reviews = api.api(path + '/approvals')
    if run['status'] == 'waiting':
        require(publication[0]['status'] in ('waiting', 'queued', 'pending') and not reviews,
                'unexpected review state')
        check_latest(api)
        pending = api.api(path + '/pending_deployments')
        require(len(pending) == 1 and pending[0]['environment']['name'] == 'release'
                and pending[0]['current_user_can_approve'] is True, 'expected one eligible release review')
        reviewers = pending[0]['reviewers']
        require(len(reviewers) == 1 and reviewers[0]['type'] == 'User'
                and reviewers[0]['reviewer']['login'] == 'DavidZenz', 'unexpected release reviewer')
        artifacts = api.api(path + '/artifacts')['artifacts']
        matches = [a for a in artifacts if a['name'] == 'reviewed-candidate' and not a['expired']]
        require(len(matches) == 1, 'missing or expired review artifact')
        print(f"Waiting for DavidZenz · release environment {pending[0]['environment']['id']} · "
              f"artifact {matches[0]['id']}. Compare the fingerprint with the run summary before approving.")
        return
    publish.check_approval(reviews)
    if run['status'] in ('queued', 'in_progress'):
        print('Approval recorded. Publication is still in progress.')
        return
    require(run['status'] == 'completed' and run['conclusion'] == 'success'
            and publication[0]['conclusion'] == 'success', 'publication did not complete successfully')
    record = api.api('releases/tags/' + tag)
    files = {name: directory / name for name in release.assets(tag)}
    publish.verify_live(api, record, tag, commit, release.notes(tag), files)
    print('Published. The latest immutable release and both public downloads match the reviewed files.')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--baseline', action='store_true', help='Check pinned assets against GitHub')
    mode.add_argument('--run', type=int, help='Inspect this exact release run from its clean checkout')
    parser.add_argument('--bundle', type=Path, help='Extracted reviewed-candidate directory')
    args = parser.parse_args()
    api = publish.GitHub()
    if args.baseline:
        check_latest(api)
    elif args.bundle:
        inspect_run(api, args.run, args.bundle)
    else:
        parser.error('--run requires --bundle')


if __name__ == '__main__':
    main()
