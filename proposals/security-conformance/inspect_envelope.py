"""Inventory projection experiment; no trust or admission is evaluated."""
import hashlib
import json

ROLE = {
    "composer-audit": "runtimeDependencyAudit",
    "composer-audit-toolchain": "toolchainDependencyAudit",
    "psalm-taint": "taintAnalysis",
    "semgrep": "codeRules",
    "opengrep": "codeRules",
    "semgrep-config": "configurationRules",
    "opengrep-config": "configurationRules",
    "gitleaks": "credentialScanning",
}
SEPARATE = ("secretScanSelfTest", "secretScan", "failClosedTests")


def describe_envelope(raw):
    """Project metadata only, preserving the report statuses and original digest.

    This reads a synthetic or already obtained normalized envelope.
    It is not a validator of the legacy report schema and does not establish
    identity, authenticity, policy compliance, or eligible evidence. The
    declared decision is deliberately not projected.
    """
    envelope = json.loads(raw)
    distribution = {role: [] for role in sorted(set(ROLE.values()))}
    unmapped = []
    for item in envelope["reports"]:
        record = {k: item[k] for k in ("provider", "version", "sha256", "scope", "status")}
        record["findingCount"] = len(item["findings"])
        role = ROLE.get(item["provider"])
        if role is None:
            unmapped.append(record)
        else:
            distribution[role].append(record)
    return {
        "envelopeSha256": hashlib.sha256(raw).hexdigest(),
        "roles": distribution,
        "unmappedReports": unmapped,
        "separateEvidenceRoles": list(SEPARATE),
    }
