#!/usr/bin/env python3
"""Compile-check every ```php example in spec/*.md with a real PHP binary.

Each example is written to a temporary file and checked twice:
  1. `php -l`      parses and compiles it (this catches, for example, hooks on
                   readonly properties, which PHP rejects at compile time);
  2. `php <file>`  executes the declarations with error_reporting=-1, so
                   link-time errors surface; any output counts as a failure.

Fragments (bare methods or statement bodies) are wrapped in a throw-away class.
Classes and interfaces declared by one example are autoloaded for the others,
so an implementation is linked against the interface the spec defines.

Requires Python >= 3.9 and PHP >= 8.4 (set PHP_BINARY to pick a binary).
Exit status: 0 when every example compiles and loads cleanly, 1 otherwise.
"""
from __future__ import annotations

import glob
import os
import re
import subprocess
import sys
import tempfile
import textwrap

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SPEC = os.path.join(ROOT, "spec")
PHP = os.environ.get("PHP_BINARY", "php")

PHP_BLOCK = re.compile(r"```php\n(.*?)```", re.S)
FILE_START = re.compile(r"\s*(namespace|final|abstract|readonly|class|interface|enum|trait)\b")
MEMBER_START = re.compile(r"\s*(public|protected|private)\s")
NAMESPACE = re.compile(r"^namespace\s+([\w\\]+);", re.M)
DECLARATION = re.compile(r"^(?:(?:final|abstract|readonly)\s+)*(?:class|interface|enum|trait)\s+(\w+)", re.M)
HEADER = "<?php\n\ndeclare(strict_types=1);\n\n"


def first_code_line(code: str) -> str:
    for line in code.splitlines():
        stripped = line.strip()
        if stripped and not stripped.startswith(("//", "/*", "*")):
            return line
    return ""


def as_php_file(number: int, code: str) -> "tuple[str, str]":
    first = first_code_line(code)
    if FILE_START.match(first):
        return HEADER + code, "file"
    if MEMBER_START.match(first):
        body = textwrap.indent(code.rstrip(), "    ")
        return HEADER + "final class __Example%d\n{\n%s\n}\n" % (number, body), "method"
    body = textwrap.indent(code.rstrip(), "        ")
    wrapper = (
        "final class __Example%d\n{\n"
        "    public function __invoke(string $class, array $row, object $metadata): void\n"
        "    {\n%s\n    }\n}\n"
    )
    return HEADER + wrapper % (number, body), "statements"


def php(*args: str) -> "subprocess.CompletedProcess[str]":
    return subprocess.run([PHP, *args], capture_output=True, text=True)


def main() -> int:
    probe = php("-r", "echo PHP_VERSION;")
    if probe.returncode != 0:
        print("cannot run " + PHP + "; install PHP >= 8.4 or set PHP_BINARY", file=sys.stderr)
        return 1
    version = probe.stdout.strip()
    if tuple(int(x) for x in version.split(".")[:2]) < (8, 4):
        print("PHP " + version + " is too old: the specification targets PHP >= 8.4", file=sys.stderr)
        return 1

    examples = []
    for path in sorted(glob.glob(os.path.join(SPEC, "*.md"))):
        text = open(path, encoding="utf-8").read()
        for match in PHP_BLOCK.finditer(text):
            line = text.count("\n", 0, match.start()) + 1
            examples.append((os.path.basename(path), line, match.group(1)))

    failures = 0
    with tempfile.TemporaryDirectory() as workdir:
        files = []
        symbols = {}
        for number, (_, _, code) in enumerate(examples, 1):
            source, kind = as_php_file(number, code)
            target = os.path.join(workdir, "example_%02d.php" % number)
            with open(target, "w", encoding="utf-8") as handle:
                handle.write(source)
            files.append((target, kind))
            if kind == "file":
                namespace = NAMESPACE.search(code)
                prefix = namespace.group(1) + "\\" if namespace else ""
                for name in DECLARATION.findall(code):
                    symbols.setdefault(prefix + name, target)

        prelude = os.path.join(workdir, "prelude.php")
        with open(prelude, "w", encoding="utf-8") as handle:
            handle.write("<?php\n$__map = " + php_array(symbols) + ";\n")
            handle.write("spl_autoload_register(static function (string $c) use ($__map): void {\n")
            handle.write("    if (isset($__map[$c])) {\n        require_once $__map[$c];\n    }\n});\n")

        print("PHP " + version + ": compiling " + str(len(examples)) + " examples from spec/")
        for (module, line, _), (target, kind) in zip(examples, files):
            lint = php("-l", target)
            detail = "" if lint.returncode == 0 else (lint.stdout + lint.stderr).strip()
            if not detail:
                run = php("-d", "error_reporting=-1", "-d", "display_errors=1",
                          "-d", "auto_prepend_file=" + prelude, target)
                if run.returncode != 0 or (run.stdout + run.stderr).strip():
                    detail = (run.stdout + run.stderr).strip()
            status = "ok  " if not detail else "FAIL"
            print("  " + status + "  " + module + ":" + str(line) + "  (" + kind + ")")
            if detail:
                failures += 1
                print("        " + detail.replace(workdir + os.sep, "").splitlines()[0])

    if failures:
        print("\n" + str(failures) + " example(s) failed on PHP " + version)
        return 1
    print("\nAll examples compile and load on PHP " + version + ".")
    return 0


def php_array(mapping: dict) -> str:
    items = ", ".join(repr(k) + " => " + repr(v) for k, v in sorted(mapping.items()))
    return "[" + items + "]"


if __name__ == "__main__":
    raise SystemExit(main())
