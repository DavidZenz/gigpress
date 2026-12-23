"""Regression checks for release preparation and controlled version changes."""
import json
from pathlib import Path
import shutil
import tempfile
import unittest
from unittest.mock import patch

import candidate
import matrix
import release


class InputsTest(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name)
        for name in ('gigpress.php', 'readme.txt', 'changelog.txt'):
            shutil.copyfile(release.ROOT / name, self.root / name)

    def test_source_disagreements(self):
        for name, key in [('gigpress.php', 'GIGPRESS_VERSION'), ('gigpress.php', 'Update URI'),
                          ('readme.txt', 'Stable tag'), ('readme.txt', 'Requires PHP'),
                          ('readme.txt', 'Requires at least'), ('changelog.txt', '= ' + release.version() + ' ='),
                          ('readme.txt', '= ' + release.version() + ' =')]:
            path = self.root / name
            original = path.read_text()
            path.write_text(original.replace(key, 'other', 1))
            with self.subTest(field=key), self.assertRaises(ValueError):
                release.version(self.root)
            path.write_text(original)
        path.write_text(original.replace(release.notes(release.version()).strip(), '* different', 1))
        with self.assertRaisesRegex(ValueError, 'notes differ'):
            release.version(self.root)

    def test_version_order_and_pins(self):
        pin = release.baseline()
        for bad in (pin['version'], '0.0.1', '02.6.1', '2.6.0-rc', '2.6', '', None):
            with self.subTest(version=bad), self.assertRaises(ValueError):
                release.check_target(bad)
        self.assertGreater(release.number('2.10.0'), release.number('2.9.9'))
        with patch.object(release, 'CONFIG', self.root / 'config.json'):
            for bad in (dict(pin, sha256=''), dict(pin, manifest_sha256='wrong'),
                        dict(pin, version=release.LEGACY['version']), dict(pin, extra=0)):
                release.CONFIG.write_text(json.dumps(bad))
                with self.assertRaises(ValueError):
                    release.baseline()

    def test_two_rehearsals_leave_source_unchanged(self):
        source = release.version()
        commit = matrix.command(['git', 'rev-parse', 'HEAD'])
        major, minor, fix = release.number(source)
        for value in (f'{major}.{minor}.{fix + 1}', f'{major}.{minor + 1}.0'):
            folder = self.root / value
            folder.mkdir()
            overrides = release.rehearsal_files(value)
            checksum = candidate.build(folder, commit, value, overrides)
            archive, manifest = (folder / f for f in release.assets(value))
            pin = dict(version=value, sha256=checksum, manifest_sha256=release.digest(manifest))
            release.verify_pair(folder, value, pin)
            with self.assertRaisesRegex(ValueError, 'source mismatch'):
                candidate.verify_package(folder, value)
            for path in (manifest, archive):
                original = path.read_bytes()
                path.write_bytes(original + b' ')
                with self.assertRaisesRegex(ValueError, 'baseline digest'):
                    release.verify_pair(folder, value, pin)
                path.write_bytes(original)
        self.assertEqual(release.version(), source)
