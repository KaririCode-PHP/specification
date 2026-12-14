# ADR-005 · Qualify construction separately from execution

Proposed for [F-01 §§F3–F5](../proposals/fluency/README.md).

## Context

A single latency average masks build cost. Reuse can retain data through
closures even when every builder property is readonly. See
[H6 and H8](../proposals/fluency/evidence.md).

## Decision

Restrict the pilot to prebuilt flows with reviewed dependencies. Bind
request data at invocation. Require alternating tenants, error recovery,
concurrent interleaving and listener cleanup tests before worker adoption.
Measure cold construction, steady execution and rebuild separately.
Require H1–H12 within the declared deployment profile before promotion.
Market comparisons require additional independent evidence.

## Consequences and reversal

Reject automatic global caching and per-request reconstruction. Owners
must document object lifetime and maintain an explicit equivalent.
On leakage, semantic drift or a failed performance bound, stop rollout,
discard affected worker instances and select the explicit composition
at bootstrap. Repeat isolation tests on that path before resuming.
