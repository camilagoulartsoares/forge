"""Run a check in its own process group and stop descendants on interruption."""

import os
import signal
import subprocess
import sys


def run_with_timeout(command, *, cwd, timeout):
    options = {"cwd": cwd, "stdout": sys.stdout, "stderr": sys.stderr, "stdin": subprocess.DEVNULL}
    if os.name == "nt":
        options["creationflags"] = subprocess.CREATE_NEW_PROCESS_GROUP | subprocess.CREATE_NO_WINDOW
    else:
        options["start_new_session"] = True
    with subprocess.Popen(command, **options) as process:
        try:
            return subprocess.CompletedProcess(command, process.wait(timeout=timeout))
        except (subprocess.TimeoutExpired, KeyboardInterrupt):
            try:
                if os.name == "nt":
                    try:
                        subprocess.run(["taskkill", "/PID", str(process.pid), "/T", "/F"],
                                       stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=5)
                    except subprocess.TimeoutExpired:
                        pass  # The finally block still reaps the leader.
                else:
                    try:
                        os.killpg(process.pid, signal.SIGKILL)
                    except ProcessLookupError:
                        pass
            finally:
                if process.poll() is None:
                    process.kill()
                process.wait()
            raise
