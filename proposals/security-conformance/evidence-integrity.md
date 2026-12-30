# Evidence integrity experiment

Status: non-normative prototype; [tracking issue 58](https://github.com/KaririCode-PHP/specification/issues/58).

The integrity experiment consumes an evidence index, externally supplied
expected identities and a mapping of artifact identifiers to bytes. It
rejects inconsistent input without resolving paths, downloading anything
or executing providers.

- Candidate revision, tree, source archive, locks, configuration, policy
  and execution identities must match the supplied external context.
- Provider inventories must match the separately supplied expectations.
- Every referenced artifact must be present and its SHA-256 must match.
- Ambiguous JSON and conflicting artifact references are rejected.

This is only a consistency check. Matching bytes does not establish trust
in the source of the expected identities, validate signatures, interpret
provider reports, or evaluate conformance. It cannot emit an admission
decision. No production execution path or permission is changed.

## Executor boundary

DevKit may expose a convenience command for execution and export of
portable reports. Execution is not authorization. The component owns the
evidence; the independently controlled authority owns the trusted inputs
and final verification. The evidence format and its verification contract
do not require a particular DevKit release. Actual command design and
implementation remain separate from this experiment and must preserve
the released standard's obligations.

## Reproduction

With the existing development-only Python JSON Schema validator:

```bash
python3 test_index.py
python3 test_integrity.py
```

The integrity experiment matches 14 synthetic artifact hashes and rejects
24 invalid cases. These are artificial fixtures, not security test results
for real components. Existing mandatory controls remain operative.
