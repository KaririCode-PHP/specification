"""Synthetic integrity checks only. No real report or release is admitted."""
import copy
import hashlib
import json
from pathlib import Path

from check_integrity import EvidenceMismatch, check_integrity

schema = json.loads(Path(__file__).with_name("evidence-index.schema.json").read_text())
digest = "a" * 64
oid = "b" * 40

def fixture():
    artifacts = {}
    def artifact(name):
        payload = ("fixture:" + name).encode()
        artifacts[name] = payload
        return {"artifact": name, "sha256": hashlib.sha256(payload).hexdigest()}

    index = {
        "schemaVersion": "0.1",
        "component": {"repository": "fixture/example", "revision": oid, "tree": oid,
                      "sourceArchiveSha256": digest, "dirty": False},
        "inputs": dict.fromkeys(schema["properties"]["inputs"]["required"], digest),
        "execution": {"runId": "fixture", "executorIdentity": "fixture"},
        "reports": {},
        "supportingEvidence": {},
    }
    for role in schema["properties"]["reports"]["required"]:
        index["reports"][role] = [
            {"provider": "fixture-" + role, "version": "0.0", "executableSha256": digest,
             "report": artifact(role)}
        ]
    for role in schema["properties"]["supportingEvidence"]["required"]:
        reference = artifact(role)
        index["supportingEvidence"][role] = [reference] if role == "sarif" else reference
    expected = {s: copy.deepcopy(index[s]) for s in ("component", "inputs", "execution")}
    expected["providers"] = {
        role: [(r["provider"], r["version"], r["executableSha256"]) for r in reports]
        for role, reports in index["reports"].items()
    }
    return index, expected, artifacts

def raw(index):
    return json.dumps(index).encode("utf-8")

def run():
    index, expected, artifacts = fixture()
    counts = check_integrity(raw(index), schema, expected, artifacts)
    assert counts == {"matchedArtifactCount": 14, "matchedReferenceCount": 14}
    cases = [
        ("wrong revision", lambda i,e,a: i["component"].update(revision="c"*40)),
        ("wrong tree", lambda i,e,a: i["component"].update(tree="c"*40)),
        ("wrong source", lambda i,e,a: i["component"].update(sourceArchiveSha256="c"*64)),
        ("wrong lock", lambda i,e,a: i["inputs"].update(runtimeLockSha256="c"*64)),
        ("wrong policy", lambda i,e,a: i["inputs"].update(policySha256="c"*64)),
        ("wrong config", lambda i,e,a: i["inputs"].update(configurationSha256="c"*64)),
        ("wrong toolchain", lambda i,e,a: i["inputs"].update(toolchainLockSha256="c"*64)),
        ("wrong execution", lambda i,e,a: i["execution"].update(runId="another")),
        ("wrong executor", lambda i,e,a: i["execution"].update(executorIdentity="another")),
        ("wrong provider", lambda i,e,a: i["reports"]["codeRules"][0].update(provider="another")),
        ("wrong version", lambda i,e,a: i["reports"]["codeRules"][0].update(version="0.1")),
        ("wrong executable", lambda i,e,a: i["reports"]["codeRules"][0].update(executableSha256="c"*64)),
        ("missing inventory", lambda i,e,a: e.pop("providers")),
        ("missing identity", lambda i,e,a: e.pop("component")),
        ("missing artifact", lambda i,e,a: a.pop("codeRules")),
        ("changed bytes", lambda i,e,a: a.update(codeRules=b"modified")),
        ("wrong type", lambda i,e,a: a.update(codeRules="not bytes")),
        ("conflicting digest", lambda i,e,a: i["supportingEvidence"]["sbom"].update(artifact="codeRules")),
        ("missing report", lambda i,e,a: i["reports"].pop("codeRules")),
        ("claimed verdict", lambda i,e,a: i.update(verdict="passed")),
    ]
    for name, mutate in cases:
        i, e, a = fixture()
        mutate(i, e, a)
        try:
            check_integrity(raw(i), schema, e, a)
        except EvidenceMismatch:
            continue
        raise AssertionError(name)
    malformed = [b'{"schemaVersion":"0.1","schemaVersion":"0.1"}',
                 b'{"schemaVersion":NaN}', b'\xff', b'{']
    for value in malformed:
        try:
            check_integrity(value, schema, expected, artifacts)
        except EvidenceMismatch:
            continue
        raise AssertionError("invalid JSON accepted")
    print(f"Integrity only: 14 artifact hashes matched, {len(cases)+len(malformed)} invalid cases rejected. No admission evaluated.")

if __name__ == "__main__":
    run()
