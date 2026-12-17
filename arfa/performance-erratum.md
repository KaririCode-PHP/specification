# Proposed erratum for ARFA 1.3 §§11.2–11.3

Editorial proposal only. I4 and the Core checklist continue to apply.

## §11.2

For ordinary values let s be the serialized byte count. Computing a fresh
SHA-256 reads Θ(s) bytes. Include serialization time and, when materialized,
O(s) temporary space. Copy-on-write can reduce copying without reducing
digest input. Account separately for custom serialization hooks.

- Creation includes the initial digest.
- Transformation includes user work, hashing the resulting state and retention.
- Reversion includes history lookup, snapshot recovery and hashing any new state.
- Pipeline time includes processor work plus these costs for every emitted
  state. Sum the individual sizes, including intermediate states. Full snapshots
  may retain their combined size when sharing is unavailable.

## §11.3

Replace the fixed SHA-256 percentage and disable recommendation with
workload-specific measurement. Reduce serialized size or combine pure steps
where intermediate versions have no observable role. Disabled retention
removes retained snapshots while the current state still requires its hash.
Bounded retention limits transition count. Neither policy guarantees a byte cap.

See the [PHP measurements and replay checks](https://github.com/KaririCode-PHP/framework/pull/22).

## Measurement (December 2026)

Experiment SE-13 of `KaririCode-PHP/examples`
([`spec-experiments/SE-13-arfa-state-cost`](https://github.com/KaririCode-PHP/examples/tree/main/spec-experiments/SE-13-arfa-state-cost))
supports §11.2: the instructions of a transition grow as Θ(s), with
exponents of 1.01 to 1.03 at each doubling of the state, in every mode of
PHP 8.4 and 8.5. Full retention adds about 38 instructions per kept
transition, exactly linear, which the fixed cost of a transition hides below
about 2,300 transitions; bounded and disabled retention do not grow. A
long-lived state, such as one a level-3 worker keeps, therefore uses bounded
retention. An implementation that kept the history as a chain, each
transition pointing to the one before, would append in O(1); appending to an
immutable PHP array copies it. This still leaves 1.3 unchanged.
