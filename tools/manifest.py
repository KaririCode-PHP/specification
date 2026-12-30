#!/usr/bin/env python3
"""Build manifest.json: the specifications of this repository in a form tools can read.

Requires Python >= 3.9. No third-party dependencies.

Nothing in the manifest is typed by hand. Versions, status and dates come from
VERSION, spec/00-README.md, CITATION.cff and the ARFA document; the rules come
from the normative text itself (§4, §13, §17, §19, §22, §24, §29, §32); every document is
listed with its SHA-256. tools/verify.py rebuilds it and fails when the
committed manifest.json differs, so the manifest cannot drift from the text.

Usage:
  python3 tools/manifest.py           # write manifest.json
  python3 tools/manifest.py --check   # exit 1 when manifest.json is stale
"""
from __future__ import annotations

import glob
import hashlib
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ARFA_DOCUMENT = "arfa/ARFA-1.3-SPECIFICATION.md"
OUTPUT = os.path.join(ROOT, "manifest.json")


def read(relative: str) -> str:
    with open(os.path.join(ROOT, relative), encoding="utf-8") as handle:
        return handle.read()


def sha256(relative: str) -> str:
    with open(os.path.join(ROOT, relative), "rb") as handle:
        return hashlib.sha256(handle.read()).hexdigest()


class Extractor:
    """Reads one value per pattern and records what it could not find."""

    def __init__(self) -> None:
        self.problems: list = []

    def one(self, label: str, pattern: str, text: str, cast=str):
        match = re.search(pattern, text, re.M)
        if not match:
            self.problems.append("manifest: cannot read " + label)
            return None
        return cast(match.group(1))

    def present(self, label: str, needle: str, text: str) -> bool:
        if needle not in text:
            self.problems.append("manifest: cannot read " + label)
            return False
        return True


def row(text: str, first_cell: str) -> str:
    """The table row whose first cell is `first_cell`, or an empty string."""
    match = re.search(r"^\| " + re.escape(first_cell) + r" \|.*$", text, re.M)
    return match.group(0) if match else ""


def arfa(x: Extractor) -> dict:
    text = read(ARFA_DOCUMENT)
    status = x.one("ARFA status", r"^\| Status \| (.+?) \|", text)
    date = x.one("ARFA date", r"^\| Date \| (.+?) \|", text)
    months = {"January": "01", "February": "02", "March": "03", "April": "04", "May": "05", "June": "06",
              "July": "07", "August": "08", "September": "09", "October": "10", "November": "11", "December": "12"}
    month_year = re.match(r"(\w+) (\d{4})$", date or "")
    license_name = x.one("ARFA license", r"^\| License \| (.+?) \|", text)
    principles = [{"id": "P" + n, "name": name} for n, name in re.findall(r"^\*\*Principle (\d): (.+?)\*\*$", text, re.M)]
    if [p["id"] for p in principles] != ["P1", "P2", "P3", "P4", "P5"]:
        x.problems.append("manifest: ARFA principles P1-P5 not found in " + ARFA_DOCUMENT)
    levels = [{"level": int(n), "name": name} for n, name in re.findall(r"^\| (\d) \| \*\*(\w+)\*\* \|", text, re.M)]
    if [level["level"] for level in levels] != [1, 2, 3]:
        x.problems.append("manifest: ARFA levels 1-3 not found in " + ARFA_DOCUMENT)
    return {
        "title": "ARFA: Adaptive Reactive Flow Architecture",
        "version": x.one("ARFA version", r"^\| Version \| ([\d.]+) \|", text),
        "status": "final" if status == "Final Release" else (status or "").lower(),
        "date": month_year.group(2) + "-" + months[month_year.group(1)] if month_year else None,
        "license": "CC-BY-4.0" if license_name == "Creative Commons Attribution 4.0 International" else license_name,
        "documents": [{"path": ARFA_DOCUMENT, "sha256": sha256(ARFA_DOCUMENT)}],
        "principles": principles,
        "levels": levels,
    }


def specification(x: Extractor) -> dict:
    index = read("spec/00-README.md")
    status = x.one("Spec status", r"^\| \*\*Status\*\* \| (.+?) \|", index) or ""
    paths = sorted(os.path.relpath(p, ROOT) for p in glob.glob(os.path.join(ROOT, "spec", "*.md")))
    return {
        "title": "KaririCode Specification",
        "version": read("VERSION").strip(),
        "status": "final" if status.startswith("Final") else "release-candidate" if status.startswith("Release candidate") else status,
        "date": x.one("CITATION date-released", r'^date-released:\s*"?([\d-]+)"?', read("CITATION.cff")),
        "arfa": x.one("ARFA version of the Spec", r"^\| \*\*Version \(all modules\)\*\* \| \*\*[\d.]+ \(ARFA ([\d.]+)\)\*\* \|", index),
        "license": "MIT",
        "documents": [{"path": p, "sha256": sha256(p)} for p in paths],
    }


def section(text: str, start: str, end: str) -> str:
    """The text between two headings, or an empty string when either is missing."""
    begin = text.find(start)
    stop = text.find(end, begin + 1) if begin >= 0 else -1
    return text[begin:stop] if begin >= 0 and stop > begin else ""


def documentation(x: Extractor, standards: str) -> dict:
    """§17: the docblock labels, the four kinds of document, the README sections and how examples run."""
    docblocks = section(standards, "### 17.1 ", "### 17.2 ")
    kinds_text = section(standards, "### 17.2 ", "### 17.3 ")
    examples = section(standards, "### 17.3 ", "### 17.4 ")
    criteria = re.findall(r"^\| \*\*(C\d) [^|]+\*\* \| ([^|]+) \|", docblocks, re.M)
    labels = [{"criterion": c, "form": "summary" if "summary" in form else "labelled paragraph",
               "labels": re.findall(r"`([A-Z][\w -]+):`", form)} for c, form in criteria]
    if [c for c, _ in criteria] != ["C1", "C2", "C3", "C4", "C5"] or not all(item["labels"] for item in labels[1:]):
        x.problems.append("manifest: §17.1 criteria C1-C5 and their labels not found")
    kinds = [{"kind": name.lower(), "where": re.findall(r"`(docs/[\w/-]+)`", where)}
             for name, where in re.findall(r"^\| \*\*([A-Z][\w -]+)\*\* \| [^|]+ \| ([^|]+) \|", kinds_text, re.M)]
    if [k["kind"] for k in kinds] != ["tutorial", "how-to guide", "reference", "explanation"]:
        x.problems.append("manifest: §17.2 kinds not found")
    readme = x.one("§17.2 README sections", r"with these sections: (.+?); `SECURITY\.md`", kinds_text) or ""
    implemented = re.findall(r"\*([A-Z]\w+)\*", x.one(
        "§17.2 README sections of implemented libraries",
        r"^(\*[A-Z]\w+\* and \*[A-Z]\w+\*) for implemented libraries, ", readme) or "")
    marker = x.one("§17.3 fragment marker", r"opens with the line `([^`]+)`", examples)
    prelude = x.one("§17.3 prelude", r"when the package has one, `([^`]+)`", examples)
    settings = re.findall(r"`([\w.]+)=(\d)`", examples)
    if [name for name, _ in settings] != ["zend.assertions", "assert.exception"]:
        x.problems.append("manifest: §17.3 PHP settings not found")
    portal = section(standards, "### 17.7 ", "## 18. ")
    profile = x.one("§17.7 portal profile", r"select the `([a-z-]+)` profile", portal)
    controls = re.findall(r"^\| `([a-z-]+)` \| [^|]+ \|$", portal, re.M)
    verdict = x.one("§17.7 applicability verdict", r"Such a result is `([a-z-]+)`, not a passing check", portal)
    if verdict != "not-applicable":
        x.problems.append("manifest: §17.7 must distinguish not-applicable from passed")
    if profile != "documentation-portal":
        x.problems.append("manifest: §17.7 expected documentation-portal profile")
    if controls != ["scope", "content", "examples", "dependencies", "security", "build", "browser", "publication"]:
        x.problems.append("manifest: §17.7 mandatory portal controls missing, duplicated or reordered")
    return {
        "docblockLabels": labels,
        "kinds": kinds,
        "readmeSections": [name for name in re.findall(r"\*([A-Z]\w+)\*", readme) if name not in implemented],
        "readmeSectionsOfImplementedLibraries": implemented,
        "portalProfile": {
            "id": profile,
            "requiredControls": controls,
            "nonApplicableVerdict": verdict,
            "ownerPolicyRequired": x.present("§17.7 owner policy", "The scanned tree alone cannot authorize a profile or relax a control", portal),
        },
        "examples": {
            "sources": re.findall(r"in `(README\.md|docs/\*\*/\*\.md)`", examples),
            "docblockFences": x.present("§17.3 docblock fences", "in a fenced `php` block of a docblock", examples),
            "exempt": re.findall(r"The examples of `([^`]+)` are exempt", examples),
            "prelude": prelude,
            "ini": {name: value for name, value in settings},
            "fragmentMarker": marker,
            "command": x.one("§17.6 examples command", r"^\| PHP examples run \(§17\.3\) \| `kcode ([\w:]+)`", standards),
        },
    }


def compatibility(x: Extractor, process: str) -> dict:
    """§32.3: the tiers a public type carries, and what an untagged one is."""
    text = section(process, "### 32.3 ", "## 33. ")
    tiers = [{"tag": tag, "covered": promise.startswith("Covered")}
             for tag, promise in re.findall(r"^\| `(@\w+)` \| ([^|]+) \|", text, re.M)]
    if [t["tag"] for t in tiers] != ["@api", "@experimental", "@internal"]:
        x.problems.append("manifest: §32.3 tiers not found")
    return {
        "tiers": tiers,
        "untagged": x.one("§32.3 untagged", r"without a tier is a \*(\w+)\*", text),
        "deprecation": x.one("§32.3 deprecation", r"with `(@deprecated [^`]+)` in its docblock", text),
    }


def contract_retirement(x: Extractor, process: str, standards: str) -> dict:
    """E-102 records a closed decision, never an executable admission verdict."""
    text = section(process, "### 32.4 ", "## 33. ")
    rows = re.findall(
        r"^\| `(KaririCode\\Contract\\[^ `]+)` \| (ADR-01[56]) \|$", text, re.M
    )
    expected = {
        "Logging\\Behavioral\\Configurable", "Logging\\Behavioral\\Loggable",
        "Logging\\Behavioral\\LoggerConfigurable", "Logging\\LogFormatter",
        "Logging\\LogHandler", "Logging\\LogLevel", "Logging\\LogProcessor",
        "Logging\\LogRotator", "Logging\\Logger", "Logging\\LoggerExtendedInterface",
        "Logging\\LoggingManager", "Logging\\Structural\\ContextAware",
        "Logging\\Structural\\FormatterAware", "Logging\\Structural\\HandlerAware",
        "Logging\\Structural\\LoggerAware", "Logging\\Structural\\ProcessorAware",
        "Processor\\Attribute\\BaseProcessorAttribute",
        "Processor\\Attribute\\CustomizableMessageAttribute",
        "Processor\\Attribute\\ProcessableAttribute", "Processor\\ProcessingResult",
        "Processor\\ValidatableProcessor",
    }
    expected_rows = {
        ("KaririCode\\Contract\\" + name, "ADR-015" if name.startswith("Logging") else "ADR-016")
        for name in expected
    }
    if len(rows) != len(expected_rows) or set(rows) != expected_rows:
        x.problems.append("manifest: E-102 exact retirement set or decision mismatch")
    x.present("E-102 package and release", "`kariricode/contract` 3.0.0", text)
    x.present("E-102 collection scope", "collection member migration remain governed by §32.3", text)
    x.present("E-102 complete proof", "complete inventory of the exact committed production and autoload scope", standards)
    return {
        "package": "kariricode/contract",
        "release": "3.0.0",
        "erratum": "E-102",
        "retiredTypes": [{"type": name, "decision": decision} for name, decision in rows],
        "mutationApplicability": "requires-independently-verified-declaration-only-proof",
    }


def performance(x: Extractor, standards: str, process: str) -> dict:
    """§13.3 and §13.4: the rules of algorithmic cost, their proof, and the instruction gate."""
    cost = section(standards, "### 13.3 ", "### 13.4 ")
    measured = section(standards, "### 13.4 ", "## 14. ")
    rules = [{"id": rule, "flags": flags.strip(), "remedy": remedy.strip()}
             for rule, flags, remedy in re.findall(r"^\| `(KC-PERF-\d{3})` \| ([^|]+) \| ([^|]+) \|", cost, re.M)]
    if not rules:
        x.problems.append("manifest: §13.3 rules not found")
    sizes = re.search(r"counts them at (\w+), (\w+) and (\w+),", cost)
    proof_modes = re.search(r"in the modes ((?:`\w+`(?:, | and )?)+)", cost)
    mode_line = re.search(r"^- \*\*Mode\.\*\*(.*)$", measured, re.M)
    default_modes = re.search(r"The gate measures `(\w+)` and `(\w+)` unless", measured)
    audit = row(process, "Algorithmic cost")
    gate = row(process, "Instruction counts")
    for label, found in (("§13.3 sizes", sizes), ("§13.3 modes", proof_modes), ("§13.4 modes", mode_line),
                         ("§13.4 default modes", default_modes), ("§29.1 algorithmic cost", audit),
                         ("§29.1 instruction counts", gate)):
        if not found:
            x.problems.append("manifest: cannot read " + label)
    tolerance = x.one("§13.4 tolerance", r"the tolerance is \*\*(\d+)%\*\*", measured, int)
    ceiling = x.one("§13.4 tolerance ceiling", r"unless the component sets another, at most (\d+)%", measured, int)
    return {
        "algorithmicCost": {
            "rules": rules,
            "proof": {
                "sizes": list(sizes.groups()) if sizes else None,
                "modes": re.findall(r"`(\w+)`", proof_modes.group(1)) if proof_modes else None,
                "php": x.one("§13.3 PHP", r"run without its configuration files \(`([^`]+)`\)", cost),
                "cycleCollector": "off" if x.present("§13.3 collector", "and the cycle collector off", cost) else None,
                "quadraticAtLeast": x.one("§13.3 flagged exponent", r"\*\*≥ ([\d.]+)\*\* for the flagged form", cost, float),
                "linearAtMost": x.one("§13.3 remedy exponent", r"\*\*≤ ([\d.]+)\*\* for the remedy", cost, float),
            },
            "baseline": {
                "key": x.one("§13.3 baseline key", r"keyed `([^`]+)`", cost),
                "setting": x.one("§13.3 baseline setting", r"`devkit\.php` names it under `([^`]+)`", cost),
                "onlyShrinks": x.present("§13.3 shrinking baseline", "The baseline only shrinks", cost),
            },
            "script": x.one("§29.1 performance script", r"`composer ([\w-]+)`", audit),
            "command": x.one("§29.1 performance command", r"`kcode ([\w:]+)`", audit),
        },
        "instructionGate": {
            "counter": x.one("§13.4 counter", r"Valgrind's Cachegrind \(`([^`]+)`\)", measured),
            "steadyPass": {
                "run": x.one("§13.4 longer run", r"a run of `([^`]+)` passes less", measured),
                "less": x.one("§13.4 shorter run", r"less those of a run of `([^`]+)` passes", measured),
                "warmup": x.one("§13.4 warm-up", r"`warmup` is (\d+) unless", measured, int),
            },
            "modes": re.findall(r"`(\w+)` \(", mode_line.group(1)) if mode_line else None,
            "defaultModes": list(default_modes.groups()) if default_modes else None,
            "uninstrumented": x.present("§13.4 instrumentation", "PCOV and Xdebug are off, `XDEBUG_MODE=off` included", measured),
            "benchmarks": x.one("§13.4 benchmarks setting", r"benchmarks behind it in `devkit\.php` under `([^`]+)`", measured),
            "tolerance": {"default": tolerance / 100 if tolerance is not None else None,
                          "max": ceiling / 100 if ceiling is not None else None},
            "undecidedPasses": False if x.present("§13.4 undecided", "cannot be decided, and the gate does not pass", measured) else None,
            "script": x.one("§29.1 benchmark script", r"`composer ([\w-]+)`", gate),
            "command": x.one("§29.1 benchmark command", r"`kcode ([\w:]+)`", gate),
            "requiredWhen": x.one("§29.1 benchmark condition", r"required when ([^|]+?) \|", gate),
        },
    }


def asvs_minimums(x: Extractor, security: str) -> dict:
    """§22: mandatory minima, excluding aspirational targets."""
    text = section(security, "## 22. ", "## 23. ")
    levels = re.findall(r"^\| \*\*L(\d)\*\* \| [^|]+ \| ([^|]+) \|$", text, re.M)
    if [int(level) for level, _ in levels] != [1, 2, 3]:
        x.problems.append("manifest: §22 ASVS levels missing, duplicated or reordered")
    default = None
    components = {}
    for number, requirement in levels:
        level = int(number)
        if requirement == "**Minimum** for every component":
            if default is not None:
                x.problems.append("manifest: §22 duplicate ASVS default minimum")
            default = level
        elif requirement.startswith("**Required** for "):
            names = requirement.removeprefix("**Required** for ").split(", ")
            for name in names:
                package = name.lower()
                if not re.fullmatch(r"[A-Za-z][A-Za-z0-9-]*", name) or package in components:
                    x.problems.append("manifest: §22 invalid or duplicated ASVS component " + name)
                else:
                    components[package] = level
        elif level != 3 or not requirement.startswith("Target for "):
            x.problems.append("manifest: §22 unrecognized ASVS requirement " + requirement)
    if default is None or not components or any(level <= default for level in components.values()):
        x.problems.append("manifest: §22 missing or inconsistent ASVS minima")
    return {"default": default, "components": dict(sorted(components.items()))}


def receipt_files(x: Extractor, security: str) -> list:
    """§24.7: the files of a security receipt, from the first cells of its table."""
    table = section(security, "**The receipt** is one directory", "**The evidence document** ")
    names = [name for cell in re.findall(r"^\| (`[^|]+) \|", table, re.M) for name in re.findall(r"`([^`]+)`", cell)]
    if "SHA256SUMS" not in names or len(names) != len(set(names)):
        x.problems.append("manifest: §24.7 files of the receipt not found")
    return names


def cognitive_reference(x: Extractor, standards: str) -> str | None:
    references = re.findall(r"numerical reference is `tomasvotruba/cognitive-complexity` version `([^`]+)`", standards)
    if len(references) != 1 or not re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+", references[0]):
        x.problems.append("manifest: missing, malformed or duplicated §13.1 cognitive reference")
        return None
    return references[0]


def legacy_cognitive_transport(x: Extractor, standards: str) -> dict:
    """Extract the closed, historic E-100 transport (not a generic whitelist)."""
    marker = "**One-time transport of existing cognitive exceptions (E-100).**"
    if standards.count(marker) != 1:
        x.problems.append("manifest: missing or duplicated E-100 transport")
        return {}
    paragraph = standards.split(marker, 1)[1].split("The fingerprint covers", 1)
    if len(paragraph) != 2:
        x.problems.append("manifest: incomplete E-100 transport")
        return {}
    expected = {
        r"KaririCode\Parser\Core\Lexer\PhpLexer::scanPhp": "src/Core/Lexer/PhpLexer.php",
        r"KaririCode\Parser\Core\Lexer\NativeTokenStream::project": "src/Core/Lexer/NativeTokenStream.php",
        r"KaririCode\Parser\Core\Token\TokenCursor::join": "src/Core/Token/TokenCursor.php",
        r"KaririCode\Parser\Core\Parser\Pratt\ExpressionParser::parse": "src/Core/Parser/Pratt/ExpressionParser.php",
    }
    table = [line for line in paragraph[0].splitlines() if line.startswith("| `")]
    entries = {}
    pattern = r"\| `([^`]+)` \| `([^`]+)` \| (\d+) \| (\d+) \| `([0-9a-f]{64})` \| `(parser-nikic/opcache)` \|"
    for line in table:
        match = re.fullmatch(pattern, line)
        if not match:
            x.problems.append("manifest: malformed E-100 row")
            continue
        method, path, old, ceiling, digest, lane = match.groups()
        if method in entries or expected.get(method) != path or min(int(old), int(ceiling)) <= 15:
            x.problems.append("manifest: unexpected, duplicate or stale E-100 row " + method)
            continue
        entries[method] = {"path": path, "historicalScore": int(old), "referenceCeiling": int(ceiling),
                           "methodSha256": digest, "lane": lane}
    if set(entries) != set(expected) or len(table) != len(expected):
        x.problems.append("manifest: incomplete E-100 method set")
    def exact(label, pattern, content):
        matches = re.findall(pattern, content)
        if len(matches) != 1:
            x.problems.append("manifest: missing or duplicate E-100 " + label)
            return None
        return matches[0]
    metadata = paragraph[0]
    fingerprint = paragraph[1].split("The first-party scorer", 1)[0]
    return {
        "package": exact("package", r"in `(kariricode/parser)` at", metadata),
        "tag": exact("tag", r"signed tag `(v5\.0\.0)`", metadata),
        "tagObject": exact("tag object", r"signed tag object is `([0-9a-f]{40})`", metadata),
        "sourceRevision": exact("source revision", r"source revision `([0-9a-f]{40})`", metadata),
        "historicalAnalyser": exact("historical analyser", r"from the historical (1\.2\.0) analyser", metadata),
        "historicalAnalyserRevision": exact("historical analyser revision", r"analyser source `([0-9a-f]{40})`", metadata),
        "referenceRevision": exact("reference revision", r"reference source is `([0-9a-f]{40})`", metadata),
        "count": x.one("E-100 count", r"with count (1) and reason", fingerprint, int),
        "reason": exact("reason", r"reason `(hot-path:parser-nikic/opcache)`", fingerprint),
        "workload": exact("workload", r"workload `(tools/quality/devkit-instructions\.php)`", fingerprint),
        "workloadSha256": exact("workload hash", r"workload [^\n]+? has SHA-256 `([0-9a-f]{64})`", fingerprint),
        "baseline": exact("baseline", r"baseline `(tools/quality/devkit-instructions\.json)`", fingerprint),
        "baselineSha256": exact("baseline hash", r"baseline `tools/quality/devkit-instructions\.json` has SHA-256 `([0-9a-f]{64})`", fingerprint),
        "php": exact("PHP", r"lane retains PHP (8\.4\.28)", fingerprint),
        "instructions": x.one("E-100 instructions", r"its (487750447) instruction reference", fingerprint, int),
        "tolerancePercent": x.one("E-100 tolerance", r"the (1)% tolerance", fingerprint, int),
        "methods": entries,
    }


def rules(x: Extractor) -> dict:
    foundations = read("spec/01-Foundations.md")
    standards = read("spec/03-Code-Standardization.md")
    security = read("spec/04-Security.md")
    process = read("spec/06-Process-and-Governance.md")
    budget = r"\| ≤ (\d+)"
    gate = {name: row(process, name) for name in ("Static analysis", "Code style", "Unit tests", "Mutation", "Type coverage")}
    flags = ("failOnRisky", "failOnWarning", "failOnNotice", "failOnDeprecation")
    levels = [{"level": int(n), "name": name} for n, name in re.findall(r"^\| \*\*(\d) — (\w+)\*\* \|", foundations, re.M)]
    principles = [{"id": pid, "name": name} for pid, name in re.findall(r"^\| \*\*(P\d)\*\* \| (.+?) \|", foundations, re.M)]
    return {
        "arfaPrinciples": principles,
        "arfaLevels": levels,
        "complexity": {
            "cyclomatic": x.one("§13 cyclomatic", r"^\| Cyclomatic complexity / method " + budget, standards, int),
            "cognitive": x.one("§13 cognitive", r"^\| Cognitive complexity / method " + budget, standards, int),
            "cognitiveReference": cognitive_reference(x, standards),
            "legacyCognitiveTransport": legacy_cognitive_transport(x, standards),
            "nesting": x.one("§13 nesting", r"^\| Nesting depth " + budget, standards, int),
            "parameters": x.one("§13 parameters", r"^\| Parameters / method " + budget, standards, int),
            "publicMethods": x.one("§13 public methods", r"^\| Public methods / class " + budget, standards, int),
            "publicMethodsBlocking": False if x.present("§13 soft public methods", "**Public methods:** reported, never failed", standards) else None,
            "matchCountsOnce": x.present("§13.1 match", "one for each `match` expression, whatever its number of arms", standards),
            "promotedReadonlyConstructorExempt": x.present("§13.1 constructor", "the constructor of a `readonly class` whose parameters are all promoted", standards),
            "legacyBaseline": "tools/complexity-baseline.json" if x.present("§13.2 baseline", "`tools/complexity-baseline.json`", standards) else None,
        },
        "performance": performance(x, standards, process),
        "qualityGate": {
            "phpstan": {"level": x.one("§29.1 PHPStan level", r"`level: (\w+)`", gate["Static analysis"]),
                        "baseline": False if "no baseline" in gate["Static analysis"] else None},
            "psalm": {"errorLevel": x.one("§29.1 Psalm level", r'`errorLevel="(\d)"`', gate["Type coverage"], int),
                      "baseline": False if "no baseline" in gate["Type coverage"] else None},
            "phpCsFixer": {"ruleSet": x.one("§29.1 PHP-CS-Fixer set", r"PHP-CS-Fixer `(@[^`]+)`", gate["Code style"]),
                           "acceptedAliases": re.findall(r"the deprecated name `(@[^`]+)` is accepted", gate["Code style"])},
            "phpunit": {flag: x.present("§29.1 " + flag, "`" + flag + "`", gate["Unit tests"]) for flag in flags},
            "mutation": {"minMsi": x.one("§29.1 MSI", r"MSI ≥ (\d+)% and covered-code", gate["Mutation"], int),
                         "minCoveredMsi": x.one("§29.1 covered MSI", r"covered-code MSI ≥ (\d+)%", gate["Mutation"], int)},
            "coverage": {"domain": x.one("§19.5 domain floor", r"floor\*\* \(≥ (\d+)% domain", standards, int),
                         "overall": x.one("§19.5 overall floor", r"≥ (\d+)% overall\)", standards, int)},
        },
        "security": {
            "minimumBlockingSeverity": x.one("§24.3 threshold", r"`minimum_blocking_severity`, which is `(\w+)` or stricter", security),
            "unknownSeverityBlocks": x.present("§24.3 unknown severity", "**Unknown severity always blocks.**", security),
            "exitStatus": {result: x.one("§24.1 " + result, r"^\| `" + result + r"` \|.*\| (\d) \|$", security, int)
                           for result in ("passed", "failed", "incomplete")},
            "asvsLevels": [int(n) for n in re.findall(r"^\| \*\*L(\d)\*\* \|", security, re.M)],
            "asvsMinimums": asvs_minimums(x, security),
            "receiptFiles": receipt_files(x, security),
        },
        "documentation": documentation(x, standards),
        "compatibility": compatibility(x, process),
        "contract30Retirement": contract_retirement(x, process, standards),
        "declarations": {
            "composerKey": "extra.kariricode",
            "required": ["arfa.level", "asvs.level"] if x.present("§29.3 G4", "| G4 | `arfa.level` **and** `asvs.level` declared |", process) else None,
            "recommended": ["spec"] if x.present("§4 spec key", "`spec` is **RECOMMENDED**", foundations) else None,
        },
    }


def build() -> tuple:
    x = Extractor()
    manifest = {
        "schemaVersion": "1.0",
        "repository": "https://github.com/KaririCode-PHP/specification",
        "generatedBy": "tools/manifest.py",
        "specifications": {"arfa": arfa(x), "kariricode": specification(x)},
        "rules": rules(x),
    }
    spec_rules = manifest["rules"]
    arfa_data = manifest["specifications"]["arfa"]
    if spec_rules["arfaPrinciples"] != arfa_data["principles"]:
        x.problems.append("manifest: §3 principle names differ from the ARFA document")
    if spec_rules["arfaLevels"] != arfa_data["levels"]:
        x.problems.append("manifest: §4 levels differ from the ARFA document")
    if manifest["specifications"]["kariricode"]["arfa"] != arfa_data["version"]:
        x.problems.append("manifest: the Spec names ARFA " + str(manifest["specifications"]["kariricode"]["arfa"])
                          + " but the ARFA document is " + str(arfa_data["version"]))
    return manifest, x.problems


def render(manifest: dict) -> str:
    return json.dumps(manifest, indent=2, ensure_ascii=False) + "\n"


def main() -> int:
    manifest, problems = build()
    for problem in problems:
        print(problem, file=sys.stderr)
    if problems:
        return 1
    text = render(manifest)
    if "--check" in sys.argv[1:]:
        current = open(OUTPUT, encoding="utf-8").read() if os.path.exists(OUTPUT) else ""
        if current != text:
            print("manifest.json is stale: run python3 tools/manifest.py", file=sys.stderr)
            return 1
        return 0
    with open(OUTPUT, "w", encoding="utf-8") as handle:
        handle.write(text)
    print("manifest.json written")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
