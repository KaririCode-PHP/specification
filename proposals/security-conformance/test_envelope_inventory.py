"""Synthetic metadata fixtures; never invoke external tools or admit a run."""
import hashlib
import json
from inspect_envelope import describe_envelope, ROLE, SEPARATE

def raw(providers, decision=True):
    pin = "a" * 64
    reports = [
        {"provider": provider, "version": "0.0", "sha256": pin, "scope": pin,
         "status": status, "findings": []}
        for provider, status in providers
    ]
    context = {"schema_version": "1.0", "revision": "b" * 40, "source_sha256": pin,
               "dirty": False, "run_id": "c" * 32, "configuration_sha256": pin,
               "policy_sha256": pin}
    return json.dumps({"context": context, "scope": pin, "reports": reports,
                       "decision": {"passed": decision, "reasons": []}}).encode()

def run():
    six = ["composer-audit", "composer-audit-toolchain", "psalm-taint",
           "semgrep", "semgrep-config", "gitleaks"]
    cases = [
        ([(p, "complete") for p in six], 6, 0),
        ([(p, "complete") for p in six if p != "psalm-taint"], 5, 0),
        ([("psalm-taint", "timeout")], 1, 0),
        ([("composer-audit", "error")], 1, 0),
        ([("gitleaks", "unavailable")], 1, 0),
        ([("semgrep", "skipped")], 1, 0),
        ([("semgrep-config", "inconclusive")], 1, 0),
        ([("opengrep-config", "not_applicable")], 1, 0),
        ([("semgrep", "complete"), ("opengrep", "complete")], 2, 0),
        ([("semgrep", "complete"), ("semgrep", "complete")], 2, 0),
        ([("unmapped-fixture", "complete")], 0, 1),
        ([], 0, 0),
    ]
    for pairs, mapped, unknown in cases:
        payload = raw(pairs)
        result = describe_envelope(payload)
        assert result["envelopeSha256"] == hashlib.sha256(payload).hexdigest()
        assert sum(map(len, result["roles"].values())) == mapped
        assert len(result["unmappedReports"]) == unknown
        assert result["separateEvidenceRoles"] == list(SEPARATE)
        assert "decision" not in result and "passed" not in result
        for role, records in result["roles"].items():
            assert [(r["provider"], r["status"]) for r in records] == [
                (p, s) for p, s in pairs if ROLE.get(p) == role
            ]
    print(f"{len(cases)} synthetic report inventories preserve status and cardinality; no admission evaluated.")

if __name__ == "__main__":
    run()
