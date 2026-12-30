# Compatibility with existing security reports

Status: design and fixture-based compatibility analysis; not a normative
change or an admission mechanism. Tracking: [issue 58](https://github.com/KaririCode-PHP/specification/issues/58).

## Reuse, do not duplicate

Specification 4.11.1 section 24 already permits an equivalent toolchain.
DevKit 1.15.0 implements the canonical evidence envelope described by
[SPEC-011](https://github.com/KaririCode-PHP/devkit/blob/v1.15.0/docs/spec/SPEC-011-security-evidence.md)
and the normalized finding and report contracts of SPEC-009 and SPEC-010.
Preserve those reports as immutable artifacts rather than requiring a new
scanner, re-encoding the envelope or pinning a new DevKit release.

| Portable role | Existing normalized provider |
| --- | --- |
| runtimeDependencyAudit | composer-audit |
| toolchainDependencyAudit | composer-audit-toolchain |
| taintAnalysis | psalm-taint |
| codeRules | semgrep or opengrep, as selected independently |
| configurationRules | semgrep-config or opengrep-config, as selected independently |
| credentialScanning | gitleaks |
| secretScanSelfTest | separate evidence, not in unified envelope |
| secretScan | separate evidence, not in unified envelope |
| failClosedTests | separate test evidence, not in unified envelope |

The six provider records may reside in the same canonical envelope.
Its byte digest is shared across those artifact references; the provider
identity locates an individual report. Neither the presence of a report
nor the reported decision implies its eligibility. A missing or
non-complete report remains distinguishable from a complete report.

## Identity boundaries

| Existing field | Correspondence or gap |
| --- | --- |
| context.revision | Portable component revision |
| context.source_sha256 | Portable source digest, only with identical measurement semantics |
| context.dirty | Portable clean-state indicator |
| context.run_id | Portable execution identity for this run |
| context.configuration_sha256 | Digest of normalized owner configuration, not raw file bytes |
| context.policy_sha256 | Digest of normalized owner policy, not raw file bytes |
| scope and reports[].scope | Existing context binding; retain rather than replace |
| reports[].provider/version/sha256 | Provider identity, version and executable digest |
| reports[].status and findings | Preserve exact status and finding records; never infer eligibility |
| decision | Retain artifact; do not accept as an admission result |

The portable index also needs independently measured repository and tree,
both lock digests, authenticated owner input digests, executor identity,
and the remaining artifact references. These are not reconstructed from
the old envelope or supplied by a candidate as trusted claims. Raw file
digests and normalized owner document digests are different identities.
An independent verifier must bind both without conflation.

## Adoption sequence

1. Preserve the exact existing evidence bytes and separately transmitted
   digest. Retain the existing approved providers and rules.
2. Associate the authenticated component identity, locks and execution
   provenance with the artifact index. Collect the auxiliary evidence
   separately; never synthesize missing results.
3. Verify the original envelope using an equivalent independently reviewed
   implementation of its exact published semantics. Prove parity on
   benign fixtures before a pilot. Distinguish integrity, completeness
   and actual security outcome.
4. Run the existing approved controls in an owner-authorized environment.
   The executor may be DevKit or a separately admitted implementation.
   The component owns its result artifacts, not the trust policy.
5. Require independent approval of the complete evidence for the exact
   candidate, including both dependency audits and the separate controls.
   Compare with the currently admitted process before any replacement.

The DevKit command can remain as-is for execution and export. No extra
release is intrinsically required for the wire format. This analysis
neither grants execution authorization nor changes the published gates.

## Local fixture evidence

Run `python3 test_envelope_inventory.py` in this directory. The 12 synthetic
cases preserve the observed provider IDs, statuses and report cardinality
(including duplicates and unmapped entries). A separate local structural
check against the published DevKit 1.15.0 JSON Schema accepted all 56
provider/status combinations. These cases are not verified security results;
no provider was executed and no eligibility or verdict was evaluated.
