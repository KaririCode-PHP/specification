# ADR-008 · Bound work and own termination

Proposed under [F-03 I2](../proposals/fluency/interaction/README.md).

## Context

A slow peer can consume capacity needed by unrelated sessions. A timeout
can race a durable commit. A promise alone establishes neither cancellation
nor resource release.

## Decision

Assign admission, remaining budget and cleanup to the interaction owner.
Cap pending output and work. Pause admission where possible, otherwise
terminate the affected session and advertise recovery. Preserve durable
state on disconnect. Reject unbounded buffering and global cancellation.

## Consequences and reversal

Clients need explicit replay rules. I4.5 tests isolation and I4.6 tests a
bounded state model. Require driver-specific cancellation and measured
memory limits before claiming end-to-end backpressure. On resource leaks
disable the affected binding and retire contaminated workers.
