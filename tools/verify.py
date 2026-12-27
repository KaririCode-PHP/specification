#!/usr/bin/env python3
"""KaririCode Specification: structural and consistency self-validation.

Requires Python >= 3.9. No third-party dependencies.
Compile-checking the PHP examples is a separate tool: tools/php_snippets.py.

Checks:
  1. Version consistency: VERSION, CITATION.cff, the top CHANGELOG entry, the
     README badge and versioning paragraph (the version it names and its
     `git tag -s` example), the `"spec"` keys, and the header and footer of
     every module.
  2. Global sections (`## N.`) are contiguous from 1.
  3. Every `§N` and `§N.M` reference resolves (a `### N.M` heading or a
     `**N.M ...` inline label). `§` is reserved for this specification;
     external documents are cited as "PER-CS 3.1, section 2.3".
  4. Every `E-NNN` reference resolves, the errata ids are contiguous from
     E-001, and every advertised "E-001 … E-NNN" range (README, index, errata
     header, CHANGELOG introduction) matches the last id.
  5. Code fences are balanced in every Markdown file.
  6. Dogfooding: the spec's own PHP obeys its antipattern bans (§18) and
     PER-CS 3.1, including the ban on hooks in readonly classes (§11).
  7. manifest.json is exactly what tools/manifest.py builds from the text, and
     the Spec agrees with the ARFA document on its version, principles and levels.
  8. The experimental ARFA catalog pins the released source and preserves the
     ordered Appendix D items and their levels. No verifier is authorized here.

Exit status: 0 when every check passes, 1 otherwise.
"""
from __future__ import annotations

import glob
import hashlib
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SPEC = os.path.join(ROOT, "spec")

SECTION_HEADING = re.compile(r"^## (\d+)\.", re.M)
SUBSECTION_HEADING = re.compile(r"^### (\d+)\.(\d+)\b", re.M)
SUBSECTION_LABEL = re.compile(r"\*\*(\d+)\.(\d+) ")
SECTION_REF = re.compile(r"§(\d+)(?:\.(\d+))?")
ERRATUM_HEADING = re.compile(r"^### E-(\d{3})\b", re.M)
ERRATUM_REF = re.compile(r"\bE-(\d{3})\b")
ERRATA_RANGE = re.compile(r"E-001\s*…\s*E-(\d{3})")
VERSION_STAMP = re.compile(r"V(\d+\.\d+\.\d+)")
PHP_BLOCK = re.compile(r"```php\n(.*?)```", re.S)

BANNED_PHP = [
    ("toArray()/fromArray()/jsonSerialize() (§9)", re.compile(r"\b(toArray|fromArray|jsonSerialize)\s*\(")),
    ("Manager/Helper/Util class (§18)", re.compile(r"class\s+\w*(Manager|Helper|Util)\b")),
    ("magic __get/__set/__call (§18)", re.compile(r"function\s+__(get|set|call)\b")),
    ("expression-bodied named method", re.compile(r"function\s+\w+\s*\([^;{]*\)\s*(?::\s*[\w\\|?]+)?\s*=>")),
    ("zero-argument getX() accessor (§18)", re.compile(r"function\s+get[A-Z]\w*\s*\(\s*\)")),
    ("setX() mutator (§18)", re.compile(r"function\s+set[A-Z]\w*\s*\(")),
    ("`fn (` with a space (PER-CS 3.1, section 7.1)", re.compile(r"\bfn\s+\(")),
    ("hook on a readonly property (§11)", re.compile(r"\breadonly\s+[\w\\?|]+\s+\$\w+\s*\{\s*(get|set)\b")),
]
HOOK = re.compile(r"\$\w+\s*\{\s*(get|set)\b")
READONLY_CLASS = re.compile(r"\breadonly\s+class\s+\w+[^{]*\{")


def read(path: str) -> str:
    with open(path, encoding="utf-8") as handle:
        return handle.read()


def class_body(code: str, open_brace: int) -> str:
    depth = 0
    for index in range(open_brace, len(code)):
        if code[index] == "{":
            depth += 1
        elif code[index] == "}":
            depth -= 1
            if depth == 0:
                return code[open_brace:index]
    return code[open_brace:]


def check_versions(version: str, modules: dict, errors: list) -> None:
    citation = re.search(r'^version:\s*"?([\d.]+)"?', read(os.path.join(ROOT, "CITATION.cff")), re.M)
    if not citation or citation.group(1) != version:
        errors.append("CITATION.cff version does not match VERSION " + version)

    changelog = re.search(r"^## \[(\d+\.\d+\.\d+)\]", read(os.path.join(ROOT, "CHANGELOG.md")), re.M)
    if not changelog or changelog.group(1) != version:
        errors.append("top CHANGELOG.md entry does not match VERSION " + version)

    readme = read(os.path.join(ROOT, "README.md"))
    if "`Version " + version + "`" not in readme:
        errors.append("README.md badge does not show `Version " + version + "`")
    if "the Spec is **" + version + "**" not in readme:
        errors.append("README.md versioning does not say the Spec is **" + version + "**")
    for tag in re.findall(r"git tag -s v(\d+\.\d+\.\d+)", readme):
        if tag != version:
            errors.append("README.md shows the release tag v" + tag + ", expected v" + version)

    for name, text in [("README.md", readme)] + sorted(modules.items()):
        for found in re.findall(r'"spec":\s*"([\d.]+)"', text):
            if found != version:
                errors.append(name + ': "spec" key is ' + found + ", expected " + version)

    for name, text in sorted(modules.items()):
        lines = text.splitlines()
        rules = [i for i, line in enumerate(lines) if line.strip() == "---"]
        footer = lines[rules[-1] + 1:] if rules else lines[-3:]
        for part, chunk in (("header", lines[:4]), ("footer", footer)):
            stamps = VERSION_STAMP.findall("\n".join(chunk))
            if version not in stamps:
                errors.append(name + ": " + part + " lacks V" + version)
            for stamp in stamps:
                if stamp != version:
                    errors.append(name + ": " + part + " carries V" + stamp + ", expected V" + version)


def check_sections(combined: str, errors: list) -> list:
    sections = sorted({int(n) for n in SECTION_HEADING.findall(combined)})
    if not sections or sections != list(range(1, sections[-1] + 1)):
        missing = sorted(set(range(1, (sections or [0])[-1] + 1)) - set(sections))
        errors.append("global sections are not contiguous; missing " + str(missing))

    defined = set(sections)
    subsections = {(int(a), int(b)) for a, b in SUBSECTION_HEADING.findall(combined)}
    subsections |= {(int(a), int(b)) for a, b in SUBSECTION_LABEL.findall(combined)}
    for major, minor in sorted(set(SECTION_REF.findall(combined))):
        if int(major) not in defined:
            errors.append("broken reference §" + major)
        elif minor and (int(major), int(minor)) not in subsections:
            errors.append("broken reference §" + major + "." + minor)
    return sections


def check_errata(modules: dict, readme: str, errors: list) -> int:
    errata_text = modules.get("07-Changelog-and-Errata.md", "")
    defined = {int(n) for n in ERRATUM_HEADING.findall(errata_text)}
    summary = re.search(r"^> \*\*Carried-forward summary\.\*\*.*$", errata_text, re.M)
    if summary:
        defined |= {int(n) for n in ERRATUM_REF.findall(summary.group(0))}
    last = max(defined) if defined else 0
    missing = sorted(set(range(1, last + 1)) - defined)
    if missing:
        errors.append("errata ids are not contiguous; missing " + ", ".join("E-%03d" % n for n in missing))

    for name, text in sorted(modules.items()):
        for ref in sorted({int(n) for n in ERRATUM_REF.findall(text)} - defined):
            errors.append(name + ": reference to undefined erratum E-%03d" % ref)

    # Only the places that advertise the full range: the README, the index, the
    # errata module's header and the CHANGELOG introduction (the bodies also cite
    # historical sub-ranges).
    changelog_intro = read(os.path.join(ROOT, "CHANGELOG.md")).split("\n## [", 1)[0]
    advertised = [("README.md", readme), ("00-README.md", modules.get("00-README.md", "")),
                  ("07 header", "\n".join(errata_text.splitlines()[:4])),
                  ("CHANGELOG.md introduction", changelog_intro)]
    for name, text in advertised:
        for found in ERRATA_RANGE.findall(text):
            if int(found) != last:
                errors.append(name + ": advertises E-001 … E-" + found + ", last defined is E-%03d" % last)
    return last


def check_php(combined: str, errors: list) -> int:
    blocks = PHP_BLOCK.findall(combined)
    code = "\n".join(blocks)
    for label, pattern in BANNED_PHP:
        if pattern.search(code):
            errors.append("spec's own PHP violates: " + label)
    for match in READONLY_CLASS.finditer(code):
        if HOOK.search(class_body(code, match.end() - 1)):
            errors.append("spec's own PHP declares a hook inside a readonly class (§11)")
    return len(blocks)


def check_manifest(errors: list) -> None:
    sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
    import manifest  # tools/manifest.py

    built, problems = manifest.build()
    errors.extend(problems)
    path = os.path.join(ROOT, "manifest.json")
    current = read(path) if os.path.exists(path) else ""
    if not problems and current != manifest.render(built):
        errors.append("manifest.json is stale: run python3 tools/manifest.py")


def unique_json_object(pairs: list) -> dict:
    result: dict = {}
    for key, value in pairs:
        if key in result:
            raise ValueError("duplicate JSON member: " + key)
        result[key] = value
    return result


def appendix_checklist(source: str) -> list:
    _, heading, appendix = source.partition("### Appendix D: Conformance Checklist\n")
    if not heading:
        return []
    appendix = appendix.split("\n## Document Metadata", 1)[0]
    levels = {"Core": 1, "Reactive": 2, "Full": 3}
    expected = []
    level = None
    for line in appendix.splitlines():
        heading = re.match(r"^\*\*(Core|Reactive|Full) Conformance\*\*", line)
        if heading:
            level = levels[heading.group(1)]
        if line.startswith("- [ ] "):
            expected.append(("ARFA-1.3-D%02d" % (len(expected) + 1), line[6:], level))
    return expected


def check_arfa_catalog(errors: list) -> None:
    relative = "arfa/ARFA-1.3-SPECIFICATION.md"
    catalog_path = os.path.join(ROOT, "arfa", "experimental-requirements.json")
    try:
        data = json.loads(read(catalog_path), object_pairs_hook=unique_json_object)
        with open(os.path.join(ROOT, relative), "rb") as source:
            normative = source.read()
        text = normative.decode("utf-8")
    except (OSError, ValueError) as failure:
        errors.append("experimental ARFA catalog could not be read: " + str(failure))
        return

    pin = {"path": relative, "sha256": hashlib.sha256(normative).hexdigest(), "version": "1.3"}
    if not isinstance(data, dict) or data.get("source") != pin:
        errors.append("experimental ARFA catalog source does not match the released text")
        return

    if set(data) != {"schemaVersion", "status", "source", "requirements"}:
        errors.append("experimental ARFA catalog contains missing or unknown fields")
    if (data.get("schemaVersion"), data.get("status")) != ("0.1", "experimental-partial"):
        errors.append("experimental ARFA catalog has an unexpected schema or status")

    rows = data.get("requirements")
    if not isinstance(rows, list) or not rows:
        errors.append("experimental ARFA catalog has no requirements")
        return
    ids = set()
    appendix = []
    for row in rows:
        if not isinstance(row, dict) or not isinstance(row.get("id"), str):
            errors.append("experimental ARFA catalog has a malformed requirement")
            continue
        rid = row["id"]
        if set(row) != {"id", "section", "capability", "obligation", "minimumArchitectureLevel",
                        "verificationStatus", "evidenceRequired"}:
            errors.append("experimental ARFA catalog has missing or unknown fields for " + rid)
        if not re.fullmatch(r"ARFA-1\.3-[A-Z0-9-]+", rid):
            errors.append("experimental ARFA catalog has an invalid requirement ID " + rid)
        if any(not isinstance(row.get(field), str) or not row[field].strip()
               for field in ("capability", "obligation", "evidenceRequired")):
            errors.append("experimental ARFA catalog has an empty predicate for " + rid)
        section = row.get("section")
        if not isinstance(section, str) or not re.fullmatch(r"Appendix D|[0-9]+(?:\.[0-9]+)+", section):
            errors.append("experimental ARFA catalog has an invalid section for " + rid)
        elif section != "Appendix D" and not re.search(
                r"^(?:#+ |\*\*Axiom )" + re.escape(section) + r"(?: |$)", text, re.M):
            errors.append("experimental ARFA catalog cites an absent section for " + rid)
        if rid in ids:
            errors.append("experimental ARFA catalog repeats requirement " + rid)
        ids.add(rid)
        if row.get("verificationStatus") != "unmapped":
            errors.append("experimental ARFA catalog assigns a verifier to " + rid)
        level = row.get("minimumArchitectureLevel")
        if type(level) is not int or level not in (1, 2, 3):
            errors.append("experimental ARFA catalog has an invalid architecture level for " + rid)
        if row.get("section") == "Appendix D":
            appendix.append((rid, row.get("obligation"), level))

    expected = appendix_checklist(text)
    if not expected or appendix != expected:
        errors.append("experimental ARFA catalog does not reproduce Appendix D text, order and levels")


def main() -> int:
    errors: list = []
    version = read(os.path.join(ROOT, "VERSION")).strip()
    paths = sorted(glob.glob(os.path.join(SPEC, "*.md")))
    if not paths:
        print("no spec/*.md found", file=sys.stderr)
        return 1

    modules = {os.path.basename(p): read(p) for p in paths}
    combined = "\n".join(modules.values())
    readme = read(os.path.join(ROOT, "README.md"))

    markdown = glob.glob(os.path.join(ROOT, "**", "*.md"), recursive=True)
    for path in sorted(markdown):
        if read(path).count("```") % 2:
            errors.append(os.path.relpath(path, ROOT) + ": unbalanced code fences")

    check_versions(version, modules, errors)
    sections = check_sections(combined, errors)
    last_erratum = check_errata(modules, readme, errors)
    php_blocks = check_php(combined, errors)
    check_manifest(errors)
    check_arfa_catalog(errors)

    print("KaririCode Specification v" + version + ": " + str(len(paths)) + " modules")
    print("  sections §1..§" + str(sections[-1] if sections else 0)
          + " · errata E-001..E-%03d" % last_erratum
          + " · " + str(php_blocks) + " PHP examples")
    if errors:
        print("\nFAILED:")
        for error in errors:
            print("  - " + error)
        return 1
    print("\nAll checks passed.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
