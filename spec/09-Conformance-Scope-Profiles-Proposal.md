# Conformance scope profiles — normative change proposal

Status: proposed; not effective until incorporated into a released Specification and its machine-readable contract. Existing §§4, 24 and 29 remain authoritative.

## Scope and admission

A scope is an independently inventoried Composer project, identified by repository and normalized relative path. Every tracked lockfile MUST be classified exactly once. Unknown, duplicate, missing or conflicting classifications MUST block admission. Classification MUST come from a reviewed policy bound to the candidate revision, not a self-selected manifest or CLI option. A caller cannot downgrade a scope. A policy change MUST be independently reviewed under repository governance.

| Profile | Purpose | G4 declarations and root quality configuration | G6 |
| --- | --- | --- | --- |
| component | distributable KaririCode library | existing requirements unchanged | existing requirements unchanged |
| application | deployable application | existing requirements unchanged | existing requirements unchanged |
| educational | executable teaching code, not deployable | quality gate for owned code; ARFA/ASVS applicability reviewed | risk-based controls, no certification claim |
| laboratory | bounded reproducible experiment | quality gate for owned code; ARFA/ASVS applicability reviewed | risk-based controls, no certification claim |
| comparator | external framework comparison | native quality and behavioral contract; no KaririCode certification claim | risk-based controls |
| legacy-fixture | isolated historical reproduction | fixture integrity and behavioral contract; no KaririCode certification claim | risk-based controls |

Deployable or distributed scopes MUST use application or component regardless of educational intent. All scopes MUST retain dependency audit, SBOM, secret scanning, and executable behavioral or integrity checks. Security exposure MUST be assessed; a profile is never a security waiver. Any non-applicable control MUST carry a reviewed rationale and policy reference, and MUST NOT be counted as passed. Missing required evidence MUST block admission. No profile may assert an unverified ARFA or ASVS level.

## Evidence contract

Reports MUST distinguish passed, failed, incomplete and not_applicable, retaining warning semantics. Reports MUST identify the scope, profile, policy digest, candidate commit, specification revision and control identifiers. Existing default invocation and exit semantics MUST remain compatible; incomplete takes precedence over failed. A profile-aware report MUST use a versioned schema. Public checks MUST NOT receive owner secrets. Trusted assessment MUST bind evidence to the exact candidate and policy, and final admission MUST reject missing, stale or mismatched evidence.

## Acceptance criteria

- Default component checks remain unchanged.
- Unknown profile, path traversal, duplicate scope, omitted lockfile, unauthorized downgrade, invalid policy and digest mismatch fail closed.
- Required failed or incomplete checks cannot be converted to warnings or not_applicable.
- Comparators and fixtures retain supply-chain and behavioral checks without invented certification.
- Application ASVS evidence remains owner-reviewed and revision-bound.
- PHP 8.4 and 8.5 regression, static analysis, mutation and security checks pass before release.
- The machine-readable contract and DevKit implementation MUST be released together before consumers migrate.
