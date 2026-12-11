"""Exercise failure propagation and executable discovery without running nested suites."""

import contextlib
import io
import subprocess
import unittest
from unittest.mock import patch

import check


class CheckRunnerTests(unittest.TestCase):
    def invoke(self, run, which=lambda name: name, argv=None, exists=lambda path: True):
        with patch("check.subprocess.run", side_effect=run), patch("check.run_with_timeout", side_effect=run), \
                patch("check.shutil.which", side_effect=which), \
                patch("check.Path.is_file", autospec=True, side_effect=exists):
            with contextlib.redirect_stdout(io.StringIO()), contextlib.redirect_stderr(io.StringIO()):
                return check.main(argv or [])

    def test_stops_at_first_failed_check(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            if command[0] == "git":
                return subprocess.CompletedProcess(command, 0, stdout=b"sample.php\0")
            return subprocess.CompletedProcess(command, 7)

        self.assertEqual(7, self.invoke(run, argv=["--only", "docs"]))
        self.assertEqual(1, len(calls))

    def test_removed_tracked_files_are_not_sent_to_linters(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"removed.php\0remaining.php\0")

        self.assertEqual(0, self.invoke(run, argv=["--only", "php"],
                                        exists=lambda path: path.name != "removed.php"))
        self.assertIn(["php", "-l", "./remaining.php"], calls)
        self.assertFalse(any("./removed.php" in command for command in calls))

    def test_unsupported_runtime_stops_before_lint(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            if command[:2] == ["node", "-e"]:
                return subprocess.CompletedProcess(command, 2)
            return subprocess.CompletedProcess(command, 0, stdout=b"source.mjs\0")

        self.assertEqual(2, self.invoke(run, argv=["--only", "js"]))
        self.assertTrue(any(command[:2] == ["node", "-e"] for command in calls))
        self.assertFalse(any("--check" in command for command in calls))

    def test_full_run_rejects_unsupported_runtime_before_cross_runtime_tests(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            if command[:2] == ['node', '-e']:
                return subprocess.CompletedProcess(command, 2)
            return subprocess.CompletedProcess(command, 0, stdout=b'source.mjs\0')

        self.assertEqual(2, self.invoke(run))
        self.assertFalse(any('unittest' in command for command in calls))

    def test_missing_runtime_is_not_success(self):
        def run(command, **kwargs):
            return subprocess.CompletedProcess(command, 0, stdout=b"sample.php\0")

        self.assertEqual(2, self.invoke(run, which=lambda name: None))

    def test_git_failure_is_operational_error(self):
        def run(command, **kwargs):
            raise subprocess.CalledProcessError(128, command)

        self.assertEqual(2, self.invoke(run))

    def test_runs_php_syntax_and_suites_and_js_tests(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            self.assertEqual(check.ROOT, kwargs["cwd"])
            return subprocess.CompletedProcess(command, 0, stdout=b"sample-test.php\0sample.test.mjs\0")

        self.assertEqual(0, self.invoke(run))
        self.assertIn(["php", "-l", "./sample-test.php"], calls)
        self.assertIn(["php", "./sample-test.php"], calls)
        self.assertIn(["node", "--test", "./sample.test.mjs"], calls)

    def test_docs_only_does_not_require_php_or_node(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"sample.php\0sample.test.mjs\0")

        self.assertEqual(0, self.invoke(run, which=lambda name: None, argv=["--only", "docs"]))
        self.assertEqual(1, len(calls))
        self.assertEqual("tools/check_docs.py", calls[0][1])

    def test_external_test_path_is_rejected_before_starting_a_runtime(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"sample-test.php\0")

        with patch("check.Path.resolve", return_value=check.ROOT.parent / "sample-test.php"):
            self.assertEqual(2, self.invoke(run, argv=["--only", "php"]))
        self.assertEqual(["git"], [command[0] for command in calls])

    def test_javascript_without_test_file_still_gets_syntax_checked(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"source.mjs\0")

        self.assertEqual(0, self.invoke(run, argv=["--only", "js"]))
        self.assertIn(["node", "--check", "./source.mjs"], calls)

    def test_file_names_starting_with_dash_are_passed_as_paths(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"-sample-test.php\0--sample.test.mjs\0")

        self.assertEqual(0, self.invoke(run))
        self.assertIn(["php", "./-sample-test.php"], calls)
        self.assertIn(["node", "--test", "./--sample.test.mjs"], calls)

    def test_uses_the_runtime_path_that_was_actually_discovered(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"sample.php\0source.mjs\0")

        self.assertEqual(0, self.invoke(run, which=lambda name: "/chosen/" + name))
        self.assertIn(["/chosen/php", "-l", "./sample.php"], calls)
        self.assertIn(["/chosen/node", "--check", "./source.mjs"], calls)

    def test_python_script_without_test_import_is_still_compiled(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            return subprocess.CompletedProcess(command, 0, stdout=b"standalone.py\0")

        self.assertEqual(0, self.invoke(run, argv=["--only", "python"]))
        self.assertIn([check.sys.executable, "-m", "py_compile", "./standalone.py"], calls)

    def test_timeout_stops_execution_and_returns_distinct_failure(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            self.assertEqual(0.1, kwargs["timeout"])
            if command[0] == "git":
                return subprocess.CompletedProcess(command, 0, stdout=b"")
            raise subprocess.TimeoutExpired(command, 0.1)

        self.assertEqual(124, self.invoke(run, argv=["--only", "docs", "--timeout", "0.1"]))
        self.assertEqual(1, len(calls))

    def test_timeout_must_be_positive_and_finite(self):
        for value in ["0", "-1", "nan", "inf", "wrong", "1e300", "4294968"]:
            with self.assertRaises(SystemExit):
                self.invoke(lambda *a, **k: None, argv=["--timeout", value])

    def test_git_diagnostic_includes_stderr_not_just_exit_status(self):
        error = subprocess.CalledProcessError(128, ["git"], stderr=b"fatal: cannot read index")
        with patch("check.subprocess.run", side_effect=error), contextlib.redirect_stderr(io.StringIO()) as output:
            self.assertEqual(2, check.main([]))
        self.assertIn("cannot read index", output.getvalue())
        self.assertNotIn("Traceback", output.getvalue())

    def test_staged_diff_failure_stops_before_runtime_checks(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            if command == ["git", "diff", "--cached", "--check"]:
                return subprocess.CompletedProcess(command, 2)
            return subprocess.CompletedProcess(command, 0, stdout=b"sample.php\0")

        self.assertEqual(2, self.invoke(run))
        self.assertEqual(["git", "diff", "--cached", "--check"], calls[-1])
        self.assertTrue(all(command[0] == "git" for command in calls))

    def test_keyboard_interrupt_stops_without_reporting_success(self):
        calls = []

        def run(command, **kwargs):
            calls.append(command)
            if command[0] == "git":
                return subprocess.CompletedProcess(command, 0, stdout=b"")
            raise KeyboardInterrupt

        self.assertEqual(130, self.invoke(run, argv=["--only", "docs"]))
        self.assertEqual(1, len(calls))


if __name__ == "__main__":
    unittest.main()
