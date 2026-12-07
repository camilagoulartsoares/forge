"""Exercise the real entry point from a directory outside the repository."""

from pathlib import Path
import subprocess
import sys
import tempfile
import os
import shutil
import unittest

SCRIPT = Path(__file__).resolve().with_name("check.py")


class CheckCliTests(unittest.TestCase):
    @unittest.skipUnless(shutil.which('node'), 'Node CLI required')
    def test_unicode_filename_can_be_checked_with_ascii_output_encoding(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            scripts = root / 'tools'
            scripts.mkdir()
            for name in ['check.py', 'processes.py']:
                shutil.copyfile(SCRIPT.with_name(name), scripts / name)
            subprocess.run(['git', 'init', '-q', str(root)], check=True, capture_output=True)
            (root / '\u4f8b.mjs').write_text('export const exemplo = 1;\n', encoding='utf-8')
            subprocess.run(['git', '-C', str(root), 'add', '-f', '--', '\u4f8b.mjs'],
                           check=True, capture_output=True)
            result = subprocess.run([sys.executable, str(scripts / 'check.py'),
                                     '--only', 'js', '--timeout', '10'],
                                    cwd=root, capture_output=True, text=True, encoding='utf-8',
                                    env={**os.environ, 'PYTHONIOENCODING': 'ascii'}, timeout=20)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertIn(r'\u4f8b.mjs', result.stdout)
        self.assertIn('OK: js checks passed', result.stdout)

    def test_absolute_entry_point_resolves_repository_from_another_cwd(self):
        with tempfile.TemporaryDirectory() as directory:
            result = subprocess.run([sys.executable, str(SCRIPT), "--only", "docs", "--timeout", "10"],
                                    cwd=directory, capture_output=True, text=True, timeout=15)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertIn("Markdown documents", result.stdout)
        self.assertIn("OK: docs checks passed", result.stdout)
        self.assertNotIn("Traceback", result.stderr)


if __name__ == "__main__":
    unittest.main()
