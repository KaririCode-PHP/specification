"""Schema-only checks; these fixtures cannot attest or admit any release."""
import copy
import json
from pathlib import Path

from jsonschema import Draft202012Validator


def run():
    schema = json.loads(Path(__file__).with_name("evidence-index.schema.json").read_text())
    Draft202012Validator.check_schema(schema)
    validator = Draft202012Validator(schema)
    digest = "a" * 64
    oid = "b" * 40
    reference = {"artifact": "synthetic.json", "sha256": digest}
    provider = {
        "provider": "fixture-only",
        "version": "0.0",
        "executableSha256": digest,
        "report": reference,
    }
    fixture = {
        "schemaVersion": "0.1",
        "component": {
            "repository": "fixture/example",
            "revision": oid,
            "tree": oid,
            "sourceArchiveSha256": digest,
            "dirty": False,
        },
        "inputs": {
            "runtimeLockSha256": digest,
            "toolchainLockSha256": digest,
            "configurationSha256": digest,
            "policySha256": digest,
        },
        "execution": {"runId": "fixture", "executorIdentity": "fixture"},
        "reports": {
            role: [copy.deepcopy(provider)]
            for role in schema["properties"]["reports"]["required"]
        },
        "supportingEvidence": {
            "sbom": reference,
            "threatModel": reference,
            "requirementsMapping": reference,
            "normalizedFindings": reference,
            "sarif": [reference],
        },
    }
    assert validator.is_valid(fixture)
    invalid = [
        ("missing provider", lambda x: x["reports"].pop("taintAnalysis")),
        ("missing report", lambda x: x["reports"]["codeRules"].clear()),
        ("dirty source", lambda x: x["component"].update(dirty=True)),
        ("missing revision", lambda x: x["component"].pop("revision")),
        ("bad hash", lambda x: x["inputs"].update(policySha256="bad")),
        ("symbolic revision", lambda x: x["component"].update(revision="main")),
        ("self-issued verdict", lambda x: x.update(verdict="passed")),
        ("missing executor", lambda x: x["execution"].pop("executorIdentity")),
        ("missing SBOM", lambda x: x["supportingEvidence"].pop("sbom")),
        ("unknown role", lambda x: x["reports"].update(madeUp=[provider])),
        ("duplicate report", lambda x: x["reports"]["secretScan"].append(provider)),
        ("missing executable hash",
         lambda x: x["reports"]["configurationRules"][0].pop("executableSha256")),
    ]
    for name, mutate in invalid:
        example = copy.deepcopy(fixture)
        mutate(example)
        assert not validator.is_valid(example), name
    print(f"Schema only: 1 synthetic index accepted, {len(invalid)} rejected. No admission evaluated.")


if __name__ == "__main__":
    run()
