#!/usr/bin/env python3
"""Build and verify a reproducible distribution from an explicit runtime allowlist."""
import hashlib
import json
import re
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parents[1]
source = (ROOT / 'gigpress.php').read_text()
version = re.search(r'^Version: ([0-9.]+)$', source, re.M).group(1)
repository = 'DavidZenz/gigpress'
assert re.fullmatch(r'[0-9]+\.[0-9]+\.[0-9]+', version)
assert f'Update URI: https://github.com/{repository}' in source.splitlines()
requires = re.search(r'^Requires at least: ([0-9.]+)$', source, re.M).group(1)
requires_php = re.search(r'^Requires PHP: ([0-9.]+)$', source, re.M).group(1)
assert f"define('GIGPRESS_VERSION', '{version}')" in source
assert f'Stable tag: {version}' in (ROOT / 'readme.txt').read_text()
assert f'= {version} =' in (ROOT / 'changelog.txt').read_text()
files = [ROOT / name for name in ('gigpress.php', 'readme.txt', 'changelog.txt')]
# Calendar compatibility instructions are referenced by the shipped readme.
files.append(ROOT / 'docs/calendar-identity-migration.md')
files.extend(ROOT / 'blocks/shows' / name for name in ('block.json', 'editor.js', 'editor.css'))
for directory, suffixes in {
    'admin': {'.php'}, 'output': {'.php'}, 'templates': {'.php'},
    'lib': {'.php'}, 'css': {'.css'}, 'scripts': {'.js'},
    'images': {'.png', '.gif', '.svg', '.jpg'}, 'langs': {'.po', '.mo', '.pot'},
}.items():
    files.extend(p for p in (ROOT / directory).rglob('*') if p.is_file() and p.suffix in suffixes)
# Obsolete PHP <5 emulation is neither referenced by production nor supported.
files = sorted(p for p in files if p.relative_to(ROOT).as_posix() != 'lib/upgrade.php')
destination = ROOT / 'dist' / f'gigpress-{version}.zip'
destination.parent.mkdir(exist_ok=True)
with ZipFile(destination, 'w', compression=ZIP_DEFLATED, compresslevel=9) as archive:
    for path in files:
        info = ZipInfo('gigpress/' + path.relative_to(ROOT).as_posix(), (2026, 11, 1, 0, 0, 0))
        info.compress_type = ZIP_DEFLATED
        info.external_attr = 0o100644 << 16
        archive.writestr(info, path.read_bytes())
with ZipFile(destination) as archive:
    assert archive.testzip() is None
    assert archive.namelist() == ['gigpress/' + p.relative_to(ROOT).as_posix() for p in files]
    for path in files:
        assert archive.read('gigpress/' + path.relative_to(ROOT).as_posix()) == path.read_bytes()
manifest = {
    'schema': 1, 'repository': repository, 'plugin': 'gigpress/gigpress.php',
    'requires': requires, 'requires_php': requires_php,
    'version': version, 'zip': destination.name, 'files': len(files),
    'bytes': destination.stat().st_size, 'sha256': hashlib.sha256(destination.read_bytes()).hexdigest(),
    'contents': {p.relative_to(ROOT).as_posix(): hashlib.sha256(p.read_bytes()).hexdigest() for p in files},
}
destination.with_suffix('.manifest.json').write_text(json.dumps(manifest, indent=2) + '\n')
print(json.dumps({key: value for key, value in manifest.items() if key != 'contents'}))
