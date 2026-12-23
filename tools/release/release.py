"""Shared release inputs. The previous installation is pinned independently of the candidate."""
import argparse
from hashlib import sha256
import json
from pathlib import Path
import re
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[2]
REPO = 'DavidZenz/gigpress'
CONFIG = Path(__file__).with_name('baseline.json')
LEGACY = json.loads((ROOT / 'docs/audits/2.4.5-package-manifest.json').read_text())
LATEST = f'https://github.com/{REPO}/releases/latest'


def require(condition, message):
    if not condition:
        raise ValueError(message)


def digest(path):
    return sha256(path.read_bytes()).hexdigest()


def number(value):
    require(isinstance(value, str) and re.fullmatch(r'(?:0|[1-9][0-9]*)(?:\.(?:0|[1-9][0-9]*)){2}', value),
            f'invalid stable version: {value!r}')
    return tuple(map(int, value.split('.')))


def assets(value):
    number(value)
    return [f'gigpress-{value}.{suffix}' for suffix in ('zip', 'manifest.json')]


def baseline():
    pin = json.loads(CONFIG.read_text())
    require(isinstance(pin, dict) and set(pin) == {'version', 'sha256', 'manifest_sha256'}
            and all(isinstance(pin[k], str) and re.fullmatch('[a-f0-9]{64}', pin[k])
                    for k in ('sha256', 'manifest_sha256')), 'invalid baseline record')
    require(number(pin['version']) > number(LEGACY['version']), 'baseline must support native updates')
    return pin


def check_target(value):
    previous = baseline()['version']
    require(number(value) > number(previous), f'target {value} must be newer than baseline {previous}')


def check_download_link(root=ROOT):
    links = re.findall(r'\[Download [^\]]+\]\(([^)]+)\)', (root / 'README.md').read_text())
    require(links and links[0] == LATEST, 'primary README download must follow releases/latest')


def field(text, label):
    values = re.findall('^' + re.escape(label) + r': (.*)$', text, re.M)
    require(len(values) == 1, f'expected one {label} declaration')
    return values[0]


def notes(value, root=ROOT):
    def first(path):
        sections = re.split(r'^= (.+?) =$', (root / path).read_text(), flags=re.M)
        require(len(sections) >= 3 and sections[1] == value and sections[2].strip(),
                f'{path}: expected nonempty release notes for {value}')
        return sections[2].strip() + '\n'

    changes = first('changelog.txt')
    require(first('readme.txt') == changes, 'readme.txt and changelog.txt release notes differ')
    return changes


def version(root=ROOT):
    source = (root / 'gigpress.php').read_text()
    readme = (root / 'readme.txt').read_text()
    value = field(source, 'Version')
    number(value)
    require(re.findall(r"define\(\s*'GIGPRESS_VERSION',\s*'([^']+)'\s*\)", source) == [value],
            'GIGPRESS_VERSION differs from Version')
    require(field(source, 'Update URI') == f'https://github.com/{REPO}', 'unexpected Update URI')
    require(field(readme, 'Stable tag') == value, 'readme.txt Stable tag differs from Version')
    for key in ('Requires at least', 'Requires PHP'):
        require(field(source, key) == field(readme, key), f'readme.txt {key} mismatch')
    notes(value, root)
    return value


def rehearsal_files(value, root=ROOT):
    """Only override the three version-bearing files in disposable builds."""
    installed = version(root)
    check_target(value)
    require(number(value) > number(installed), 'rehearsal target must be newer than the checkout')
    old = f'= {installed} ='
    heading = f'= {value} =\n\n* Unpublished upgrade rehearsal for {value}.\n\n' + old
    source = (root / 'gigpress.php').read_text()
    source = source.replace(f'Version: {installed}\n', f'Version: {value}\n', 1)
    source = source.replace(f"define('GIGPRESS_VERSION', '{installed}')", f"define('GIGPRESS_VERSION', '{value}')", 1)
    readme = (root / 'readme.txt').read_text().replace(f'Stable tag: {installed}\n', f'Stable tag: {value}\n', 1)
    return {'gigpress.php': source.encode(), 'readme.txt': readme.replace(old, heading, 1).encode(),
            'changelog.txt': (root / 'changelog.txt').read_text().replace(old, heading, 1).encode()}


def verify_pair(folder, value, pin=None):
    """Check the archive against the complete manifest before installing either release."""
    archive, manifest = [folder / name for name in assets(value)]
    checksum = digest(archive)
    if pin is not None:
        require(value == pin['version'] and checksum == pin['sha256']
                and digest(manifest) == pin['manifest_sha256'], 'published baseline digest mismatch')
    data = json.loads(manifest.read_text())
    require(data['schema'] == 1 and data['repository'] == REPO and data['version'] == value
            and data['plugin'] == 'gigpress/gigpress.php' and data['zip'] == archive.name
            and data['bytes'] == archive.stat().st_size and data['sha256'] == checksum
            and len(data['contents']) == data['files'], 'manifest mismatch')
    with ZipFile(archive) as package:
        require(sorted(package.namelist()) == sorted('gigpress/' + f for f in data['contents']),
                'ZIP file inventory')
        for path, expected in data['contents'].items():
            require(sha256(package.read('gigpress/' + path)).hexdigest() == expected, 'content mismatch ' + path)
        header = package.read(data['plugin']).decode()
        require(field(header, 'Version') == value and field(header, 'Requires at least') == data['requires']
                and field(header, 'Requires PHP') == data['requires_php']
                and field(header, 'Update URI') == f'https://github.com/{REPO}', 'package header mismatch')
    return data


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--candidate', action='store_true', help='Require a newer release than the pinned installation')
    args = parser.parse_args()
    current = version()
    check_download_link()
    previous = baseline()['version']
    require(number(current) >= number(previous), 'checkout older than baseline')
    if args.candidate:
        check_target(current)
    print(f'GigPress {current}, previous release {previous}, metadata consistent')
