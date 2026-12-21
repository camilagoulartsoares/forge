"""Validate UTF-8 JSON fixtures, rejecting ambiguous keys and non-standard numbers."""

import argparse
import json
import math
from pathlib import Path
import re
import sys


SURROGATE = re.compile(r"[\ud800-\udfff]")


def unique_keys(pairs):
    result = {}
    for key, value in pairs:
        if key.startswith("\0"):
            raise ValueError("JSON key starts with NUL")
        if key in result:
            raise ValueError(f"duplicate key: {ascii(key)}")
        validate_unicode(key)
        result[key] = value
    return result


def reject_constant(value):
    raise ValueError(f"non-standard number: {value}")


def finite_float(value):
    result = float(value)
    if not math.isfinite(result):
        raise ValueError(f"number outside finite float range: {value}")
    return result


def finite_integer(value):
    finite_float(value)  # Match PHP/JS finite range without losing Python integer precision.
    return int(value)


def validate_unicode(value):
    if SURROGATE.search(value):
        raise ValueError(f"unpaired Unicode surrogate: {ascii(value)}")


def validate(path):
    result = json.loads(Path(path).read_text(encoding="utf-8"),
                        object_pairs_hook=unique_keys, parse_constant=reject_constant, parse_float=finite_float, parse_int=finite_integer)
    pending = [(result, 0)]
    while pending:
        value, depth = pending.pop()
        if isinstance(value, (dict, list)) and depth >= 511:
            raise ValueError("JSON exceeds nesting limit")
        if isinstance(value, str):
            validate_unicode(value)
        if isinstance(value, dict):
            pending.extend((item, depth + 1) for item in value.values())
        elif isinstance(value, list):
            pending.extend((item, depth + 1) for item in value)
    return result


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("paths", nargs="+")
    args = parser.parse_args(argv)
    errors = []
    for name in args.paths:
        try:
            validate(name)
        except (OSError, ValueError, RecursionError) as error:
            errors.append(f"{name}: {error}")
    if errors:
        print("\n".join(errors), file=sys.stderr)
        return 1
    print(f"OK: {len(args.paths)} JSON files")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
