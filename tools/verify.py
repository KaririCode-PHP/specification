#!/usr/bin/env python3
"""
KaririCode Specification — self-validation.

Checks, over spec/*.md:
  1. every module carries the version stamp from /VERSION;
  2. global sections (## N.) are contiguous 1..N with no gaps;
  3. every referenced section (§N) resolves to a defined section;
  4. code fences are balanced in every file;
  5. dogfooding — the spec's own PHP examples obey its own antipatterns
     (no toArray/fromArray/jsonSerialize, no Manager/Helper/Util classes,
      no magic __get/__set/__call, no expression-bodied named methods).

Exit code 0 on success, 1 on any failure. No third-party dependencies.
"""
from __future__ import annotations
import glob
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SPEC = os.path.join(ROOT, "spec")


def fail(msg: str, bucket: list[str]) -> None:
    bucket.append(msg)


def main() -> int:
    errors: list[str] = []

    version = open(os.path.join(ROOT, "VERSION")).read().strip()
    files = sorted(glob.glob(os.path.join(SPEC, "*.md")))
    if not files:
        print("no spec/*.md found", file=sys.stderr)
        return 1

    combined = ""
    for f in files:
        text = open(f, encoding="utf-8").read()
        combined += "\n" + text
        name = os.path.basename(f)

        # 1. version stamp
        if version not in text:
            fail(f"{name}: missing version stamp {version!r}", errors)

        # 4. balanced fences
        if text.count("```") % 2 != 0:
            fail(f"{name}: unbalanced ``` code fences", errors)

    # 2. contiguous global sections
    secs = sorted({int(m) for m in re.findall(r"^## (\d+)\.", combined, re.M)})
    if secs and secs != list(range(1, secs[-1] + 1)):
        gaps = sorted(set(range(1, secs[-1] + 1)) - set(secs))
        fail(f"section numbering not contiguous; missing: {gaps}", errors)

    # 3. cross-reference resolution
    defined = set(secs)
    referenced = {int(s) for s, _ in re.findall(r"§(\d+)(?:\.(\d+))?", combined)}
    broken = sorted(referenced - defined)
    if broken:
        fail(f"broken section cross-references: §{broken}", errors)

    # 5. dogfooding on PHP blocks
    code = "\n".join(re.findall(r"```php\n(.*?)```", combined, re.S))
    banned = {
        "toArray()/fromArray()/jsonSerialize()": r"\b(toArray|fromArray|jsonSerialize)\s*\(",
        "Manager/Helper/Util class": r"class\s+\w*(Manager|Helper|Util)\b",
        "magic __get/__set/__call": r"function\s+__(get|set|call)\b",
        "expression-bodied named method": r"function\s+\w+\s*\([^;{]*\)\s*(?::\s*[\w\\\|\?]+)?\s*=>",
    }
    for label, pat in banned.items():
        if re.search(pat, code):
            fail(f"spec's own examples violate its antipattern: {label}", errors)

    # report
    print(f"KaririCode Specification v{version} — verifying {len(files)} modules")
    print(f"  sections present: §1..§{secs[-1] if secs else 0}")
    print(f"  errata blocks: {len(re.findall(r'^### E-\d+', combined, re.M))}")
    if errors:
        print("\nFAILED:")
        for e in errors:
            print(f"  - {e}")
        return 1
    print("\nAll checks passed.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
