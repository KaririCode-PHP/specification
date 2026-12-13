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
