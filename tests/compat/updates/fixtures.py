"""Prepare verified installation archives in the disposable browser fixture directory."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parents[3] / 'tools/release'))
import candidate
import release


def published(name, version):
    target = output / name
    cached = release.ROOT / 'dist' / name
    if cached.is_file():
        shutil.copyfile(cached, target)
    else:
        url = f'https://github.com/{release.REPO}/releases/download/{version}/{name}'
        subprocess.run(['curl', '-fsSL', '--retry', '3', '--proto', '=https', url, '-o', target], check=True)
    return target


output = Path(sys.argv[1])
legacy = release.LEGACY
start = published(legacy['zip'], legacy['version'])
release.require(release.digest(start) == legacy['sha256'], 'legacy ZIP digest mismatch')
pin = release.baseline()
previous = pin['version']
for name in release.assets(previous):
    published(name, previous)
release.verify_pair(output, previous, pin)

if 'GIGPRESS_CANDIDATE_DIR' in os.environ:
    target = os.environ['GIGPRESS_TARGET']
    release.check_target(target)
    for name in release.assets(target):
        shutil.copyfile(Path(os.environ['GIGPRESS_CANDIDATE_DIR']) / name, output / name)
else:
    # Standalone browser exercise only. Never return synthetic evidence to the release matrix.
    target = release.version()
    overrides = None
    if target == previous:
        major, minor, fix = release.number(previous)
        target = f'{major}.{minor}.{fix + 1}'
        overrides = release.rehearsal_files(target)
    release.check_target(target)
    print(f'Standalone upgrade exercise to {target}', file=sys.stderr)
    candidate.build(output, candidate.revision(), target, overrides)

release.verify_pair(output, target)
(output / 'transition.json').write_text(json.dumps(dict(
    legacy=legacy['version'], previous=previous, target=target)))
