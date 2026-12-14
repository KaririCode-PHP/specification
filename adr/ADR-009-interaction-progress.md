# ADR-009 · Confirm progress at the consumer boundary

Proposed under [F-03 I3](../proposals/fluency/interaction/README.md).

## Context

Socket writes, receiver commits and acknowledgement can finish at different
times. A worker may stop after the effect is visible but before confirming.

## Decision

Persist the receiver effect under a stable event and destination identity
before acknowledgement. Track ordered checkpoints per stream scope and
epoch. Deduplicate redelivery or reconcile uncertain effects explicitly.
Reject automatic acknowledgement on dispatch and cursor advancement from
a successful local write alone.

## Consequences and reversal

Retain event identity through the full retry horizon. I4.3, I4.4 and I4.7
exercise distinct recovery boundaries. On a gap or inconsistent receipt,
pause delivery, preserve the ledger and reconcile against the receiver.
Require a real broker test before promising cross-service delivery.
