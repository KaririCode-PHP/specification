# Portable security evidence index

Status: experimental schema, outside the released standard.
Tracking: [Specification issue 58](https://github.com/KaririCode-PHP/specification/issues/58).

The index is an interchange format for locating the inputs and output
artifacts of a security conformance run. Its schema names required control
roles rather than prescribing a DevKit executable, a repository workflow,
or a release version. A role can contain multiple reports when the
independently trusted configuration requires multiple providers.

The component identity and committed inputs are explicit. Each report
names its actual provider and executable digest; supporting evidence has
separate artifact references. A toolchain lock is an identity, not an
implicit dependency on a particular tool. An artifact reference is
opaque; this schema does not authorize file access or fetching.

## Scope of validation

Schema validation checks the shape of the index. It does not establish
artifact integrity, executable provenance, trust in the executor,
completeness relative to the actual owner policy, or the contents of any
report. It does not decide admission and deliberately contains no verdict
field. A syntactically valid index with missing actual artifacts is
still incomplete for conformance.

A future conforming verifier must reject ambiguous JSON, independently
obtain trusted policy and source identity, verify the separately
transmitted integrity records, validate actual reports under the
approved rules, and recompute the decision. Required provider coverage,
rule equivalence, pin verification and the existing fail-closed semantics
remain governed by the normative security specification. The prototype
cannot replace any of these obligations.

## Reproducible structural check

The JSON Schema uses Draft 2020-12. The local exploratory test
`test_index.py` uses the already available Python JSON Schema validator
as a development-only tool:

```bash
python3 test_index.py
```

One artificial index is accepted structurally and twelve malformed
variants are rejected. All identifiers are fixtures and no tool execution,
security finding, real attestation or admission is represented. No runtime
dependency or production workflow is introduced.
