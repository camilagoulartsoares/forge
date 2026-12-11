"""Run repository checks from any working directory, stopping at the first failure."""

from pathlib import Path
import argparse
import math
import shutil
import subprocess
import sys

from processes import run_with_timeout


ROOT = Path(__file__).resolve().parents[1]


def positive_timeout(raw):
    message = "timeout must be positive and at most 4294967 seconds"
    try:
        value = float(raw)
    except ValueError:
        raise argparse.ArgumentTypeError(message) from None
    if not math.isfinite(value) or value <= 0 or value > 4294967:
        raise argparse.ArgumentTypeError(message)
    return value


def main(argv=None) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--only", choices=["docs", "python", "php", "js"])
    parser.add_argument("--timeout", type=positive_timeout, help="maximum seconds per command")
    args = parser.parse_args(argv)
    selected = args.only
    try:
        files = []
        if selected != 'docs':
            result = subprocess.run(
                ["git", "ls-files", "-z", "--cached", "--others", "--exclude-standard"],
                cwd=ROOT, capture_output=True, check=True, timeout=args.timeout,
            )
            files = sorted({name for name in result.stdout.decode("utf-8").split("\0")
                            if name and (ROOT / name).is_file()})
        php_files = ["./" + name for name in files if name.endswith(".php")] if selected in (None, "php") else []
        js_files = ["./" + name for name in files if name.endswith(".mjs")] if selected in (None, "js") else []
        js_tests = [name for name in js_files if name.endswith(".test.mjs")]
        python_files = ["./" + name for name in files if name.endswith(".py")] if selected in (None, "python") else []
        json_files = ["./" + name for name in files if name.endswith(".json")] if selected in (None, "python") else []
        for name in php_files + js_files + python_files + json_files:
            if not (ROOT / name).resolve().is_relative_to(ROOT):
                print(f"Check input outside repository: {name}", file=sys.stderr)
                return 2
        executables = {}
        for executable, needed in [("php", php_files), ("node", js_files)]:
            if needed:
                resolved = shutil.which(executable)
                if resolved is None:
                    print(f"Required executable not found: {executable}", file=sys.stderr)
                    return 2
                executables[executable] = resolved
        commands = []
        if selected is None:
            commands.extend([["git", "diff", "--check"], ["git", "diff", "--cached", "--check"]])
        if php_files:
            commands.append(["php", "-r", 'if (PHP_VERSION_ID < 70400 || PHP_INT_SIZE < 8) { fwrite(STDERR, "PHP 7.4+ on a 64-bit build required.\\n"); exit(2); }'])
        if js_files:
            commands.append(["node", "-e", "const [major, minor] = process.versions.node.split('.').map(Number); if (major < 18 || (major === 18 && minor < 13)) { console.error('Node.js 18.13+ required for test mocks.'); process.exit(2); }"])
        if selected in (None, "docs"):
            commands.append([sys.executable, "tools/check_docs.py"])
        if selected in (None, "python"):
            if python_files:
                commands.append([sys.executable, "-m", "py_compile", *python_files])
            if json_files:
                commands.append([sys.executable, "tools/check_json.py", *json_files])
            commands.append([sys.executable, "-m", "unittest", "discover", "-s", "tools", "-p", "test_*.py"])
        commands.extend(["php", "-l", name] for name in php_files)
        commands.extend(["php", name] for name in php_files if name.endswith("-test.php"))
        commands.extend(["node", "--check", name] for name in js_files)
        if js_tests:
            commands.append(["node", "--test", *js_tests])
        for command in commands:
            if command[0] in executables:
                command = [executables[command[0]], *command[1:]]
            print("RUN: " + " ".join(command), flush=True)
            result = (run_with_timeout(command, cwd=ROOT, timeout=args.timeout)
                      if args.timeout is not None else subprocess.run(command, cwd=ROOT))
            if result.returncode:
                return result.returncode if result.returncode > 0 else 1
    except KeyboardInterrupt:
        print("Checks interrupted.", file=sys.stderr)
        return 130
    except subprocess.TimeoutExpired as error:
        print(f"Check timed out after {error.timeout} seconds: {error.cmd}", file=sys.stderr)
        return 124
    except subprocess.CalledProcessError as error:
        detail = (error.stderr or b"").decode("utf-8", errors="replace").strip()
        print(f"Cannot enumerate repository files: {detail or error}", file=sys.stderr)
        return 2
    except (OSError, UnicodeError, RuntimeError) as error:
        print(f"Cannot run checks: {error}", file=sys.stderr)
        return 2
    print(f"OK: {selected or 'all repository'} checks passed")
    return 0


if __name__ == "__main__":
    sys.stdout.reconfigure(errors="backslashreplace")
    raise SystemExit(main())
