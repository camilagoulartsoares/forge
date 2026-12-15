"""Real process-tree timeout regression; all children belong to this test."""

import ctypes
import os
from pathlib import Path
import signal
import subprocess
import sys
import tempfile
import time
import unittest
from unittest.mock import MagicMock, patch

from processes import run_with_timeout


def alive(pid):
    if os.name == "nt":
        kernel = ctypes.windll.kernel32
        kernel.OpenProcess.restype = ctypes.c_void_p
        handle = kernel.OpenProcess(0x100000, False, pid)
        if not handle:
            return False
        try:
            return kernel.WaitForSingleObject(ctypes.c_void_p(handle), 0) == 258
        finally:
            kernel.CloseHandle(ctypes.c_void_p(handle))
    try:
        os.kill(pid, 0)
        state = Path(f"/proc/{pid}/stat")
        return not (state.exists() and state.read_text().rpartition(")")[2].split()[0] == "Z")
    except (ProcessLookupError, FileNotFoundError):
        return False


def wait_until_stopped(pid, timeout=1):
    deadline = time.monotonic() + timeout
    while alive(pid):
        remaining = deadline - time.monotonic()
        if remaining <= 0:
            return False
        time.sleep(min(0.01, remaining))
    return True


class ProcessTimeoutTests(unittest.TestCase):
    def test_exit_wait_rechecks_process_after_scheduler_delay(self):
        with patch("test_processes.alive", side_effect=[True, False]), \
                patch("test_processes.time.monotonic", return_value=0), \
                patch("test_processes.time.sleep") as sleep:
            self.assertTrue(wait_until_stopped(123))
        sleep.assert_called_once_with(0.01)

    def test_exit_wait_still_fails_when_process_survives_deadline(self):
        with patch("test_processes.alive", return_value=True), \
                patch("test_processes.time.monotonic", side_effect=[0, 1]), \
                patch("test_processes.time.sleep") as sleep:
            self.assertFalse(wait_until_stopped(123))
        sleep.assert_not_called()

    def test_process_name_with_spaces_and_parentheses_keeps_the_state_field(self):
        state = MagicMock()
        state.exists.return_value = True
        state.read_text.return_value = "123 (worker ) pool) Z 1 123 123"
        with patch("test_processes.Path", return_value=state), \
                patch("test_processes.os.name", "posix"), \
                patch("test_processes.os.kill"):
            self.assertFalse(alive(123))

    def test_process_disappearing_before_stat_read_is_not_alive(self):
        state = MagicMock()
        state.exists.return_value = True
        state.read_text.side_effect = FileNotFoundError("Process was reaped")
        with patch("test_processes.Path", return_value=state), \
                patch("test_processes.os.name", "posix"), \
                patch("test_processes.os.kill"):
            self.assertFalse(alive(123))
        state.read_text.assert_called_once()

    def test_timeout_stops_grandchild_instead_of_only_the_leader(self):
        with tempfile.TemporaryDirectory() as directory:
            pidfile = Path(directory) / "child.pid"
            code = "import subprocess,sys,time; from pathlib import Path; child=subprocess.Popen([sys.executable,'-c','import time; time.sleep(60)']); Path(sys.argv[1]).write_text(str(child.pid)); time.sleep(60)"
            pid = None
            try:
                with self.assertRaises(subprocess.TimeoutExpired):
                    run_with_timeout([sys.executable, "-c", code, str(pidfile)], cwd=directory, timeout=3)
                self.assertTrue(pidfile.exists(), "Child did not start before deadline")
                pid = int(pidfile.read_text())
                self.assertTrue(wait_until_stopped(pid), "Grandchild survived timeout")
            finally:
                if pidfile.exists():
                    pid = int(pidfile.read_text())
                if pid and alive(pid):
                    if os.name == "nt":
                        subprocess.run(["taskkill", "/PID", str(pid), "/T", "/F"], capture_output=True, timeout=5)
                    else:
                        os.kill(pid, signal.SIGKILL)

    def test_failed_tree_termination_still_reaps_the_leader(self):
        process = MagicMock()
        process.pid = 123
        process.wait.side_effect = [subprocess.TimeoutExpired(["check"], 1), 0]
        process.poll.return_value = None
        target = "processes.subprocess.run" if os.name == "nt" else "processes.os.killpg"
        with patch("processes.subprocess.Popen") as popen, patch(target, side_effect=OSError("termination failed")):
            popen.return_value.__enter__.return_value = process
            with self.assertRaises(OSError):
                run_with_timeout(["check"], cwd=".", timeout=1)
        process.kill.assert_called_once()
        self.assertEqual(2, process.wait.call_count)

    @unittest.skipUnless(os.name == "nt", "Windows taskkill required")
    def test_taskkill_timeout_does_not_replace_the_check_deadline(self):
        process = MagicMock()
        process.pid = 123
        deadline = subprocess.TimeoutExpired(["check"], 1)
        process.wait.side_effect = [deadline, 0]
        process.poll.return_value = None
        with patch("processes.subprocess.Popen") as popen, \
                patch("processes.subprocess.run", side_effect=subprocess.TimeoutExpired(["taskkill"], 5)):
            popen.return_value.__enter__.return_value = process
            with self.assertRaises(subprocess.TimeoutExpired) as error:
                run_with_timeout(["check"], cwd=".", timeout=1)
        self.assertIs(deadline, error.exception)
        process.kill.assert_called_once()

    def test_keyboard_interrupt_terminates_and_reaps_a_check_without_a_deadline(self):
        process = MagicMock()
        process.pid = 123
        process.wait.side_effect = [KeyboardInterrupt(), 0]
        process.poll.return_value = 0
        target = 'processes.subprocess.run' if os.name == 'nt' else 'processes.os.killpg'
        with patch('processes.subprocess.Popen') as popen, patch(target) as terminate:
            popen.return_value.__enter__.return_value = process
            with self.assertRaises(KeyboardInterrupt):
                run_with_timeout(['check'], cwd='.', timeout=None)
        self.assertEqual(process.wait.call_args_list[0].kwargs, {'timeout': None})
        terminate.assert_called_once()
        self.assertEqual(2, process.wait.call_count)

    def test_success_preserves_exit_code(self):
        result = run_with_timeout([sys.executable, "-c", "raise SystemExit(7)"], cwd=Path(__file__).parent, timeout=3)
        self.assertEqual(7, result.returncode)


if __name__ == "__main__":
    unittest.main()
