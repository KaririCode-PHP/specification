# ADR-006 · Place durable effects behind an authorized operation

Proposed for [F-02](../proposals/fluency/operation/README.md). Experimental.
Builds on ADR-003 through ADR-005 and the [review](../proposals/fluency/review/README.md).

## Context

A calculation can succeed while a write rolls back. A committed write can
outlive a lost response. The customer needs the same order when changing
channel. Reusing a cached HTTP response would couple authorization and
projection to the original request. A retrying stage cannot determine
whether an independent broker or receiver already committed.

## Decision

Keep transport decoding, credentials and presentation at the edge. The
application owns the versioned operation, its authorization and the exact
unit of work. Use ARFA for deterministic preparation and decisions. Recheck
mutable preconditions inside the transaction. Persist a stable business
result and the intent to deliver together. Separate delivery confirmation
from order acceptance. Keep required audit within the transaction.
Recover an ambiguous outcome by scoped lookup under fresh authorization.

Reject an automatic transaction around arbitrary callbacks. The framework
cannot infer shared connections, external effects or retry safety. Reject a
universal repository interface until two distinct adapters demonstrate
the same guarantees. Do not publish a builder or add dependencies to Contract.

## Consequences

A durable operation needs explicit schema, retention, failure mapping and
an owner for reconciliation. The application pays for lock contention,
audit storage and receipt retention. Pure calculations do not incur this
cost. H12 performance bounds remain open for this path.

## Reconsideration and rollback

Revisit after a second persistence implementation, real receiver, independent
domain and adverse scheduling tests. Reject any adapter that exposes
another actor's result, changes a replay or leaves a partial commit.
Withdraw its ingress, drain in-flight work, preserve receipt and event IDs,
reconcile uncertain writes, then restore the verified writer against the
same ledger. Never erase a reservation to force a retry.
