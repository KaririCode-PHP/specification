#!/usr/bin/env python3
"""Decide gate G6 from a security receipt, without the tool that wrote it (§24.7).

A receipt is the directory an executor leaves after it ran every check of §24.2
on one exact revision. This program shares no code with an executor and runs
none. It measures the candidate itself, in a checkout its caller made, and takes
the digests of SHA256SUMS and of the owner's documents from its caller. A verdict
the receipt states is never trusted: one that differs from the recomputed verdict
makes the receipt incomplete.

    python3 tools/verify_security_receipt.py --receipt DIR --sums-sha256 HEX \\
        --repository OWNER/NAME --checkout DIR \\
        --config-sha256 HEX --policy-sha256 HEX

Exit status (§24.1): 0 passed, 1 failed, 2 incomplete.
Requires Python >= 3.9 and git. No third-party dependencies.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import subprocess
import sys

# The files §24.7 asks of a receipt. It can hold others: SHA256SUMS covers them, and nothing here reads them.
FILES = (
    "target.txt", "source.txt", "locks.sha256",
    "security-config.json", "security-policy.json",
    "security-evidence.json", "security-scan.exit",
    "secret-scan.exit", "secret-selftest.exit",
    "fail-closed.exit", "fail-closed.log",
)
# The checks of §24.2 the evidence document records, and the providers that serve each one.
CHECKS = {
    "dependency audit": {"composer-audit"},
    "toolchain audit": {"composer-audit-toolchain"},
    "taint analysis": {"psalm-taint"},
    "code rules": {"semgrep", "opengrep"},
    "configuration rules": {"semgrep-config", "opengrep-config"},
    "secret scanning": {"gitleaks"},
}
SEVERITIES = ("info", "low", "medium", "high", "critical")
WEAKEST_THRESHOLD = "medium"  # §24.3: medium or stricter
MAX_FILE, MAX_EVIDENCE, MAX_REPORTS, MAX_FINDINGS, MAX_DEPTH = 67_108_864, 8_388_608, 64, 10_000, 16

HEX40, HEX64 = r"[0-9a-f]{40}", r"[0-9a-f]{64}"
TOKEN = r"[A-Za-z0-9][A-Za-z0-9._:+-]{0,127}"
SEGMENT = r"(?!\.{1,2}(?:/|$))[A-Za-z0-9._+@-]+"
SUBJECT = {
    "source": SEGMENT + "(?:/" + SEGMENT + ")*",
    "package": r"[A-Za-z0-9][A-Za-z0-9._:/@+~-]*",
    "control": r"[A-Za-z0-9][A-Za-z0-9._:/@+~-]*",
}
STATUSES = ("complete", "error", "timeout", "unavailable", "skipped", "inconclusive", "not_applicable")
# The text fields of a finding, in version 1.0 of the evidence. The three of OPTIONAL can be null.
FINDING_TEXT = {
    "category": r"sast|sca|secret|configuration|infrastructure|other",
    "confidence": r"unknown|low|medium|high",
    "cve": r"CVE-[0-9]{4}-[0-9]{4,16}",
    "cvss_vector": r"CVSS:(?:3\.[01]|4\.0)(?:/[A-Z]{1,4}:[A-Z0-9]{1,4}){1,40}",
    "cwe": r"CWE-[1-9][0-9]{0,8}",
    "occurrence": TOKEN,
    "provider": TOKEN,
    "provider_sha256": HEX64,
    "provider_version": TOKEN,
    "rule": TOKEN,
    "schema_version": r"1\.0",
    "severity": "unknown|" + "|".join(SEVERITIES),
    "subject": r"[\x21-\x7e]{1,1024}",
    "subject_kind": "|".join(SUBJECT),
}
OPTIONAL = ("cve", "cvss_vector", "cwe")
FINDING = sorted([*FINDING_TEXT, "cvss_tenths", "line"])


class Incomplete(Exception):
    """The input is no evidence for this candidate. It never becomes a pass (§24.1)."""


def require(condition: bool, reason: str) -> None:
    if not condition:
        raise Incomplete(reason)


def digest(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def encode(value) -> bytes:
    """The canonical bytes of the evidence: the given field order, no whitespace, slashes as they are."""
    return json.dumps(value, separators=(",", ":"), ensure_ascii=True).encode()


def matches(pattern: str, value) -> bool:
    return isinstance(value, str) and re.fullmatch(pattern, value, re.ASCII) is not None


def integer(value, low: int, high: int) -> bool:
    return type(value) is int and low <= value <= high


def decode(data: bytes, name: str):
    """JSON without a repeated key, a number JSON does not have or a deep nesting."""
    def pairs(items):
        require(len({key for key, _ in items}) == len(items), name + ": a key is repeated")
        return dict(items)

    def refuse(token):
        raise Incomplete(name + ": " + token + " is no JSON number")

    def depth(value) -> int:
        inner = value.values() if isinstance(value, dict) else value if isinstance(value, list) else None
        return 0 if inner is None else 1 + max(map(depth, inner), default=0)

    try:
        value = json.loads(data.decode("utf-8"), object_pairs_hook=pairs, parse_constant=refuse)
        require(depth(value) <= MAX_DEPTH, name + ": the nesting is too deep")
    except (ValueError, RecursionError) as error:
        raise Incomplete(name + " is no JSON document") from error
    return value


# --- The receipt and the candidate ---------------------------------------------------------------

def read(directory: str, name: str) -> bytes:
    path = os.path.join(directory, name)
    require(os.path.isfile(path) and not os.path.islink(path), name + " is missing")
    require(os.path.getsize(path) <= MAX_FILE, name + " is too large")
    with open(path, "rb") as handle:
        return handle.read()


def lines(data: bytes, pattern: str, name: str) -> dict:
    """The two groups `pattern` finds in every line, keyed by the group `key`."""
    try:
        rows = [re.fullmatch(pattern, line, re.ASCII) for line in data.decode("ascii").splitlines()]
    except UnicodeDecodeError as error:
        raise Incomplete(name + " has another form") from error
    require(bool(rows) and all(rows), name + " has another form")
    result = {row["key"]: row["value"] for row in rows}
    require(len(result) == len(rows), name + " names something twice")
    return result


def checksums(data: bytes, name: str) -> dict:
    return lines(data, r"(?P<value>[0-9a-f]{64})  (?:\./)?(?P<key>[A-Za-z0-9._/-]+)", name)


def fields(data: bytes, name: str) -> dict:
    return lines(data, r"(?P<key>[a-z][a-z0-9_]*)=(?P<value>[\x21-\x7e]+)", name)


def load(directory: str, sums_sha256: str) -> dict:
    """The bytes of every file SHA256SUMS lists, each one checked against its digest."""
    sums = read(directory, "SHA256SUMS")
    require(digest(sums) == sums_sha256, "SHA256SUMS is not the file that was announced")
    files = {}
    for name, expected in checksums(sums, "SHA256SUMS").items():
        require("/" not in name, "SHA256SUMS names a file outside the receipt")
        files[name] = read(directory, name)
        require(digest(files[name]) == expected, name + " is not the file SHA256SUMS lists")
    for name in FILES:
        require(name in files, name + " is missing")
    return files


def measure(checkout: str) -> dict:
    """The identity of the candidate, read from the objects of its commit and never from the receipt."""
    def git(*arguments: str) -> bytes:
        done = subprocess.run(["git", "-C", checkout, *arguments], capture_output=True, check=False)
        require(done.returncode == 0, "git cannot read the candidate: " + " ".join(arguments))
        return done.stdout

    return {
        "revision": git("rev-parse", "HEAD").decode().strip(),
        "tree": git("rev-parse", "HEAD^{tree}").decode().strip(),
        "source_sha256": digest(git("archive", "--format=tar", "HEAD")),
        "composer.lock": digest(git("show", "HEAD:composer.lock")),
        "devkit.lock": digest(git("show", "HEAD:devkit.lock")),
    }


def check_identity(files: dict, candidate: dict, repository: str) -> None:
    require(fields(files["target.txt"], "target.txt").get("repository") == repository,
            "the receipt belongs to another repository")
    source = {name: candidate[name] for name in ("revision", "tree", "source_sha256")}
    require(fields(files["source.txt"], "source.txt") == source, "the receipt belongs to another revision")
    locks = checksums(files["locks.sha256"], "locks.sha256")
    for name in ("composer.lock", "devkit.lock"):
        require(locks.get(name) == candidate[name], "the receipt belongs to another " + name)
    # The lock of the toolchain that ran, when the executor installed one, is the committed one (§19.6).
    require(locks.get(".kcode/composer.lock", candidate["devkit.lock"]) == candidate["devkit.lock"],
            "the toolchain that ran is not the one of devkit.lock")


# --- The evidence document -----------------------------------------------------------------------

def owner_configuration(document) -> dict:
    """The normalized configuration the evidence binds: sorted ids, five fields for each provider."""
    require(isinstance(document, dict) and document.get("schema_version") in ("1.0", "1.1"),
            "the configuration has another form")
    try:
        keys = ("version", "path", "sha256", "timeout_ms", "output_bytes")
        providers = {entry["id"]: {key: entry[key] for key in keys} for entry in document["providers"]}
        required = sorted(document["required"])
        require(len(providers) == len(document["providers"]), "the configuration defines a provider twice")
        require(len(set(required)) == len(required) and set(required) <= set(providers),
                "the configuration requires a provider it does not define")
        result = {"schema_version": document["schema_version"], "required": required,
                  "providers": {name: providers[name] for name in sorted(providers)}}
        if document["schema_version"] == "1.1":
            transport = document["composer_transport"]
            result["composer_transport"] = {key: transport[key] for key in ("mode", "endpoint") if key in transport}
    except (KeyError, TypeError) as error:
        raise Incomplete("the configuration has another form") from error
    return result


def owner_threshold(document) -> str:
    require(isinstance(document, dict) and sorted(document) == ["minimum_blocking_severity", "schema_version"]
            and document["schema_version"] == "1.0" and document["minimum_blocking_severity"] in SEVERITIES,
            "the policy has another form")
    return document["minimum_blocking_severity"]


def check_owner_rules(configuration: dict, threshold: str) -> None:
    """The owner's documents can be stricter than §24.2 and §24.3, never weaker."""
    for check, providers in CHECKS.items():
        require(not providers.isdisjoint(configuration["required"]), "the configuration leaves out the " + check)
    require(SEVERITIES.index(threshold) <= SEVERITIES.index(WEAKEST_THRESHOLD),
            "the policy lets a " + WEAKEST_THRESHOLD + " finding pass")


def finding_is_valid(record) -> bool:
    if not isinstance(record, dict) or list(record) != FINDING:
        return False
    if not all(matches(pattern, record[name]) or (record[name] is None and name in OPTIONAL)
               for name, pattern in FINDING_TEXT.items()):
        return False
    kind, score = record["subject_kind"], record["cvss_tenths"]
    placed = integer(record["line"], 1, 2_147_483_647) if kind == "source" else record["line"] is None
    scored = score is None or (integer(score, 0, 100) and record["cvss_vector"] is not None)
    return placed and scored and matches(SUBJECT[kind], record["subject"])


def report_is_valid(report) -> bool:
    return (isinstance(report, dict)
            and list(report) == ["provider", "version", "sha256", "scope", "status", "findings"]
            and matches(r"[a-z][a-z0-9-]{0,63}", report["provider"])
            and matches(r"[A-Za-z0-9][A-Za-z0-9.+_-]{0,63}", report["version"])
            and matches(HEX64, report["sha256"]) and matches(HEX64, report["scope"])
            and report["status"] in STATUSES
            and isinstance(report["findings"], list) and all(map(finding_is_valid, report["findings"])))


def evaluate(configuration: dict, threshold: str, scope: str, reports: list) -> list:
    """The reasons that speak against a pass (§24.1, §24.3). An empty list is a pass."""
    names = [report["provider"] for report in reports]
    reasons = {"missing:" + name for name in configuration["required"] if name not in names}
    reasons |= {"duplicate:" + name for name in names if names.count(name) > 1}
    for report in reports:
        name, pin = report["provider"], configuration["providers"].get(report["provider"])
        if pin is None:
            reasons.add("unregistered:" + name)
        elif (report["version"], report["sha256"]) != (pin["version"], pin["sha256"]):
            reasons.add("pin_mismatch:" + name)
        if report["scope"] != scope:
            reasons.add("scope_mismatch:" + name)
        if report["status"] != "complete":
            reasons.add("incomplete:" + name + ":" + report["status"])
        for finding in report["findings"]:
            origin = (finding["provider"], finding["provider_version"], finding["provider_sha256"])
            if origin != (name, report["version"], report["sha256"]):
                reasons.add("finding_origin_mismatch:" + name)
            severity = finding["severity"]
            if severity == "unknown" or SEVERITIES.index(severity) >= SEVERITIES.index(threshold):
                reasons.add("blocking_finding:" + name + ":" + digest(encode(finding)))
    return sorted(reasons)


def recompute(evidence: bytes, configuration: dict, threshold: str, revision: str, source_sha256: str) -> list:
    """The reasons the recorded reports give. Raises Incomplete when the bytes are not those of this candidate."""
    require(len(evidence) <= MAX_EVIDENCE, "the evidence is too large")
    require(matches(HEX40 + "|" + HEX64, revision) and matches(HEX64, source_sha256), "the candidate is not named exactly")
    record = decode(evidence, "the evidence")
    require(isinstance(record, dict) and list(record) == ["context", "scope", "reports", "decision"]
            and isinstance(record["context"], dict), "the evidence has another form")
    require(matches(r"[0-9a-f]{32}", record["context"].get("run_id")), "the evidence names no run")
    context = {
        "schema_version": "1.0", "revision": revision, "source_sha256": source_sha256, "dirty": False,
        "run_id": record["context"]["run_id"], "configuration_sha256": digest(encode(configuration)),
        "policy_sha256": digest(encode({"schema_version": "1.0", "minimum_blocking_severity": threshold})),
    }
    require(record["context"] == context, "the evidence belongs to another candidate, configuration or policy")
    scope, reports = digest(encode(context)), record["reports"]
    require(isinstance(reports, list) and len(reports) <= MAX_REPORTS and all(map(report_is_valid, reports)),
            "a report of the evidence has another form")
    require(sum(len(report["findings"]) for report in reports) <= MAX_FINDINGS, "the evidence holds too many findings")
    ordered = sorted((dict(report, findings=sorted(report["findings"], key=encode)) for report in reports), key=encode)
    reasons = evaluate(configuration, threshold, scope, ordered)
    rebuilt = {"context": context, "scope": scope, "reports": ordered,
               "decision": {"passed": not reasons, "reasons": reasons}}
    require(encode(rebuilt) == evidence, "the evidence is not what its own reports give")
    return reasons


# --- The checks with a record of their own, and the decision -------------------------------------

def exit_status(files: dict, name: str) -> int:
    require(matches(r"[0-9]{1,3}\n?", files[name + ".exit"].decode("ascii", "replace")), name + ".exit holds no exit status")
    return int(files[name + ".exit"])


def fail_closed_tests(log: bytes) -> dict:
    """How many tests of the group ran, from the summary PHPUnit writes last."""
    text = re.sub(r"\x1b\[[0-9;]*m", "", log.decode("utf-8", "replace"))
    summaries = re.findall(r"^(?:OK \((\d+) tests?, \d+ assertions?\)|Tests: (\d+), (.*))$", text, re.M)
    if not summaries:
        return {"run": 0, "left_out": 0}
    simple, total, rest = summaries[-1]
    left_out = sum(map(int, re.findall(r"(?:Skipped|Incomplete): (\d+)", rest)))
    return {"run": int(simple or total) - left_out, "left_out": left_out}


def separate_reasons(files: dict) -> list:
    reasons = []
    for name in ("secret-scan", "fail-closed"):
        status = exit_status(files, name)
        if status == 1:
            reasons.append("blocking_result:" + name)
        elif status != 0:
            reasons.append("incomplete:" + name + ":" + str(status))
    if exit_status(files, "secret-selftest") != 0:
        reasons.append("incomplete:secret-selftest:" + str(exit_status(files, "secret-selftest")))
    if fail_closed_tests(files["fail-closed.log"])["run"] < 1:
        reasons.append("incomplete:fail-closed:no test ran")
    return reasons


def outcome(reasons: list) -> str:
    if not reasons:
        return "passed"
    return "failed" if all(reason.startswith("blocking_") for reason in reasons) else "incomplete"


def decide(files: dict, candidate: dict, repository: str, config_sha256: str, policy_sha256: str) -> dict:
    """The decision on one receipt whose files are already checked against SHA256SUMS."""
    check_identity(files, candidate, repository)
    for name, expected in (("security-config.json", config_sha256), ("security-policy.json", policy_sha256)):
        require(digest(files[name]) == expected, name + " is not the document the owner approved")
    configuration = owner_configuration(decode(files["security-config.json"], "the configuration"))
    threshold = owner_threshold(decode(files["security-policy.json"], "the policy"))
    check_owner_rules(configuration, threshold)
    reasons = recompute(files["security-evidence.json"], configuration, threshold,
                        candidate["revision"], candidate["source_sha256"])
    if exit_status(files, "security-scan") != EXIT[outcome(reasons)]:
        reasons.append("inconsistent:security-scan:the executor states another verdict")
    reasons += separate_reasons(files)
    return {"result": outcome(reasons), "reasons": reasons, "repository": repository,
            **{name: candidate[name] for name in ("revision", "tree", "source_sha256")},
            "evidence_sha256": digest(files["security-evidence.json"]),
            "fail_closed_tests": fail_closed_tests(files["fail-closed.log"])}


EXIT = {"passed": 0, "failed": 1, "incomplete": 2}


def main(arguments: list) -> int:
    parser = argparse.ArgumentParser(description="Decide gate G6 from a security receipt (§24.7).")
    for name in ("receipt", "sums-sha256", "repository", "checkout", "config-sha256", "policy-sha256"):
        parser.add_argument("--" + name, required=True)
    options = parser.parse_args(arguments)
    try:
        for value in (options.sums_sha256, options.config_sha256, options.policy_sha256):
            require(matches(HEX64, value), "an announced digest is no SHA-256")
        decision = decide(load(options.receipt, options.sums_sha256), measure(options.checkout),
                          options.repository, options.config_sha256, options.policy_sha256)
    except (Incomplete, OSError) as error:
        decision = {"result": "incomplete", "reasons": [str(error)]}
    print(json.dumps(decision, indent=2))
    return EXIT[decision["result"]]


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
