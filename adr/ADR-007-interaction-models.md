# ADR-007 · Bind operations to interaction models

Proposed under [F-03 I1](../proposals/fluency/interaction/README.md).

## Context

Order creation changes durable state. Status is a read over that state.
Both may travel over HTTP. Their effects and replay policies differ.

## Decision

Keep operation identity separate from delivery model and encoding.
Declare channel capabilities at the composition root. Compare the selected
business fields at equivalent revisions and retain native failure semantics.
Reject a universal transport response and a separate business implementation
per channel. Keep selection, framing and error mapping in adapters.

## Consequences and reversal

Bindings require independent tests for authorization, errors and recovery.
I4.1 and I4.2 exercise the shared projection. Withdraw any divergent binding
and retain the verified operation and receipts. Reconsider a shared API only
after another domain demonstrates the same decisions.
