# Tool-independent security conformance

Status: adopted. Specification 4.12.0 makes it normative in §24.7 (erratum
E-103), and only that text binds. This directory keeps the proposal and its
experiments as they were written.
Tracking: [Specification issue 58](https://github.com/KaririCode-PHP/specification/issues/58).

The standard leaves one part of the proposal out, the artifact index of
[`evidence-index.md`](evidence-index.md): `SHA256SUMS` already lists the files
of a receipt. [`tools/verify_security_receipt.py`](../../tools/verify_security_receipt.py)
decides the gate; the programs of this directory decide nothing.

## Decision

Security conformance is an ecosystem obligation, not a dependency on the
lifecycle of a developer tool. A component may produce its own evidence,
while an independent authority validates it. A tool may implement those
operations without becoming the authority or a prerequisite to ship.

| Responsibility | Owner |
| --- | --- |
| Requirements, decision semantics and evidence contract | Specification |
| Threat model, requirements mapping, source-bound evidence and SBOM | Component |
| Trusted policy, provider approval and independent verification | Maintainer |
| Execution and report adapters | Admitted tool implementations |

DevKit is one implementation. An equivalent implementation must demonstrate
the same assurance properties before adoption. No package needs to import
DevKit at runtime. No component should require a new DevKit release simply
because it has a new candidate.

## Assurance contract

The evidence model must identify the component, exact revision and tree,
committed inputs, tool and provider identity, applicable policy, execution
provenance, complete required results, and verification decision. It must
remain portable across approved executors.

The verifier independently establishes the identity of the candidate and
trusted policy, checks integrity and completeness, evaluates the required
controls, and emits the decision. A candidate cannot approve its own
execution policy or claim a passing decision from incomplete evidence.

The existing severity threshold, provider coverage, fail-closed checks,
integrity requirements, supply-chain controls and signed-release rules
are preserved. A missing, stale, inconsistent or unverifiable result
remains incomplete. A negative security result remains failed.

## Migration sequence

1. Specify the interoperable evidence format and verification obligations
   without selecting a specific executable.
2. Review equivalence criteria for all mandatory controls and distinguish
   the normative obligations from implementation-specific command names.
3. Validate the proposed contract against the existing admitted mechanism
   with benign fixtures covering complete, failed, incomplete, stale and
   inconsistent evidence.
4. Perform a controlled pilot for one exact component candidate in an
   independently authorized execution context.
5. Review the result, then publish the normative update through the
   standard release process.
6. Adopt the approved mechanism component by component, reusing only exact,
   independently verifiable evidence and keeping the current controls
   operative during transition.
7. Retire the temporary central pilot only after its useful evidence has
   been preserved and the replacement is independently demonstrated.

## Acceptance criteria

- The replacement produces an equivalent decision for the same complete
  evidence under the same trusted policy.
- Required controls and trust boundaries cannot be weakened by a candidate.
- Incomplete or stale evidence cannot admit a release.
- An independently verified component can progress without waiting for a
  newer DevKit release or a DevKit-specific admission PR.
- Documentation, tests and release evidence agree.

No production workflow, provider configuration, security permission,
normative threshold or release state is altered by this proposal.
