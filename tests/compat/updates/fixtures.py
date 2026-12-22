"""Build synthetic, unpublished versions outside the checkout with the production builder."""
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile

root = Path(__file__).resolve().parents[3]
output = Path(sys.argv[1])
baseline = json.loads((root / 'docs/audits/2.4.5-package-manifest.json').read_text())
original = root / 'dist' / baseline['zip']
if not original.exists():
    original = output / baseline['zip']
    subprocess.run(['curl', '--fail', '--location', '--silent', '--show-error',
                    'https://github.com/DavidZenz/gigpress/releases/download/2.4.5/' + baseline['zip'],
                    '--output', str(original)], check=True)
if hashlib.sha256(original.read_bytes()).hexdigest() != baseline['sha256']:
    raise SystemExit('2.4.5 ZIP does not match the recorded release digest')
if original.parent != output:
    shutil.copyfile(original, output / original.name)

with tempfile.TemporaryDirectory() as work:
    source = Path(work)
    for folder in ('admin', 'output', 'templates', 'lib', 'css', 'scripts', 'images', 'langs'):
        shutil.copytree(root / folder, source / folder)
    for name in ('tools/package-release.py', 'docs/calendar-identity-migration.md'):
        (source / name).parent.mkdir(exist_ok=True)
        shutil.copyfile(root / name, source / name)
    for version in ('2.5.0', '2.5.1'):
        if version == '2.5.0' and os.environ.get('GIGPRESS_CANDIDATE_DIR'):
            candidate = Path(os.environ['GIGPRESS_CANDIDATE_DIR'])
            for suffix in ('zip', 'manifest.json'):
                shutil.copyfile(candidate / f'gigpress-{version}.{suffix}', output / f'gigpress-{version}.{suffix}')
            manifest = json.loads((output / 'gigpress-2.5.0.manifest.json').read_text())
            if manifest['version'] != version or manifest['sha256'] != hashlib.sha256((output / 'gigpress-2.5.0.zip').read_bytes()).hexdigest():
                raise ValueError('candidate digest mismatch')
            continue
        plugin = (root / 'gigpress.php').read_text()
        plugin = re.sub(r'^Version: [0-9.]+$', 'Version: ' + version, plugin, flags=re.M)
        plugin = re.sub(r"define\('GIGPRESS_VERSION', '[0-9.]+'\)", f"define('GIGPRESS_VERSION', '{version}')", plugin)
        (source / 'gigpress.php').write_text(plugin)
        readme = re.sub(r'^Stable tag: [0-9.]+$', 'Stable tag: ' + version, (root / 'readme.txt').read_text(), flags=re.M)
        (source / 'readme.txt').write_text(readme)
        (source / 'changelog.txt').write_text(f'= {version} =\nSynthetic update fixture\n' + (root / 'changelog.txt').read_text())
        subprocess.run([sys.executable, str(source / 'tools/package-release.py')], check=True, stdout=subprocess.DEVNULL)
        for artifact in (source / 'dist').glob(f'gigpress-{version}.*'):
            shutil.copyfile(artifact, output / artifact.name)
