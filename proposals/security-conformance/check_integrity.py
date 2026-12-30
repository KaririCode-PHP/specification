"""Offline evidence-integrity experiment. Not an admission verifier."""
import hashlib
import json
from collections.abc import Mapping

from jsonschema import Draft202012Validator


class EvidenceMismatch(ValueError):
    """An evidence index is malformed or does not match supplied inputs."""


def unique_object(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise EvidenceMismatch("duplicate JSON member: " + key)
        result[key] = value
    return result


def invalid_constant(value):
    raise EvidenceMismatch("invalid JSON constant: " + value)


def parse_index(raw, schema):
    try:
        index = json.loads(raw.decode("utf-8"), object_pairs_hook=unique_object,
                           parse_constant=invalid_constant)
    except (UnicodeError, ValueError, RecursionError) as error:
        raise EvidenceMismatch("invalid evidence index") from error
    if not Draft202012Validator(schema).is_valid(index):
        raise EvidenceMismatch("index does not conform to schema")
    return index


def check_integrity(raw: bytes, schema: dict, expected: Mapping, artifacts: Mapping):
    """Compare an index with externally supplied identities and artifact bytes.

    No path resolution, network access, signature verification, scanner execution,
    report interpretation or admission decision. The caller supplies expected
    identities and already retrieved bytes; this experiment does not prove trust
    in that caller or validate the security contents of those bytes.
    """
    index = parse_index(raw, schema)
    for section in ("component", "inputs", "execution"):
        if section not in expected or index[section] != expected[section]:
            raise EvidenceMismatch("identity mismatch: " + section)

    inventory = expected.get("providers")
    if not isinstance(inventory, Mapping) or set(inventory) != set(index["reports"]):
        raise EvidenceMismatch("missing external provider inventory")
    references = []
    for role, reports in index["reports"].items():
        listed = [(r["provider"], r["version"], r["executableSha256"]) for r in reports]
        if sorted(listed) != sorted(inventory[role]):
            raise EvidenceMismatch("provider inventory mismatch: " + role)
        references.extend(r["report"] for r in reports)

    for role, reference in index["supportingEvidence"].items():
        references.extend(reference if role == "sarif" else [reference])

    verified = {}
    for reference in references:
        identifier, digest = reference["artifact"], reference["sha256"]
        if identifier in verified:
            if verified[identifier] != digest:
                raise EvidenceMismatch("conflicting artifact digest")
            continue
        payload = artifacts.get(identifier)
        if not isinstance(payload, bytes):
            raise EvidenceMismatch("missing artifact bytes: " + identifier)
        if hashlib.sha256(payload).hexdigest() != digest:
            raise EvidenceMismatch("artifact digest mismatch: " + identifier)
        verified[identifier] = digest
    return {"matchedArtifactCount": len(verified), "matchedReferenceCount": len(references)}
