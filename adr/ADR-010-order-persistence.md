# ADR-010 · Substitute storage by operation capability

Proposed under [F-04](../proposals/fluency/persistence/README.md).
Local to the fluency experiments. No new package requirement.

## Context

The same order may be retried on a process running another adapter.
A compatible method signature is insufficient if that process interprets
a different key, reads a stale projection or commits only part of the write.
F-02 ties acceptance to four durable records. F-03 exposes their effects
through multiple channels.

## Decision

Keep the authorized order decision in one place. Give the application
two small ports for a scoped status read and an atomic order write.
Bind a concrete implementation at the edge using trusted configuration.
The writer owns one transaction on one primary connection. The operation
chooses authorization, input, replay and pricing policy. No SQL reaches
the decision. Derive the public projection independently of storage types.

Require one effective insertion for every mandatory record. A silently
skipped audit row is a failed write. Reuse the original scope, digest,
identifiers and immutable projection during cutover. A failed lookup
cannot stand in for absence. Treat an unconfirmed write as uncertain.

## Alternatives

A generic CRUD repository cannot express the required reservation and
receipt semantics. A cache can accelerate a qualified projection but cannot
decide this write. Two independent writes to old and new stores introduce
an extra partial-commit state. Prefer a shared ledger during adapter changes.
A physical database migration requires a separate consistency protocol.

## Consequences and reversal

Pin driver, isolation, schema and registry versions. Re-run both mixed
schedules before rollout. Limit extra user-facing surface until another
domain needs the same abstractions. On any projection, isolation or ledger
mismatch stop admission, reconcile by scoped key and event, then route
back to the prior adapter against that ledger. Retire connections after
uncertain commit or failed cleanup. Never replay blindly into an empty store.
