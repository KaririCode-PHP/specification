# Fluency research plan · FL-12 through FL-19

Proposed sequence under [ADR-012](../../adr/ADR-012-arfa-developer-experience.md).
The [FL-11 studies](https://github.com/KaririCode-PHP/examples/tree/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide)
supply the baseline. Preserve ARFA 1.3 and the released API throughout the experiments.
A passing cell qualifies only its named operation, adapters, versions and workload.

## Decision record for each step

Pin the subject, comparator, environment, corpus and failure schedule before running.
Publish the command, raw outcomes, exclusions and a reviewable verdict per cell.
Use **pass** for all required checks observed, **fail** for a counterexample and
**open** for missing or inconclusive evidence. Carry open cells forward explicitly.
An unsupported capability blocks activation for a profile that requires it.
A failed invariant blocks promotion even if another metric improves.

| Step | Question and required demonstration | Blocking observation |
| --- | --- | --- |
| [FL-12](equivalence/README.md) | Can the same prepared checkout cross memory, SQLite and PostgreSQL? Compare decisions, ARFA state and effects. [FL-12B](equivalence/extended.md) exercises sensor checkpoints, scoped edits and PostgreSQL contention. | A changed handler, lost cause, partial effect or scope leak |
| [FL-13](protocols/README.md) | Can [F-03](interaction/README.md) map HTTP and a message consumer to one command? Replay equivalent inputs with verified identities and trace transport decoding through confirmation. | Wire types in the domain, untrusted identity or acknowledgement before commit |
| [FL-14](resilience/README.md) | Under [F-02](operation/README.md), inject failure before commit, lost confirmation and redelivery. Bound attempts and elapsed time, reconcile uncertain outcomes and verify the final ledger. | Duplicate effect, silent loss or blind retry after uncertainty |
| [FL-14B](resilience/README.md#fl-14b--local-policy-experiment) | Compare a worker-local circuit with the standard policy, under identical healthy replay and the same recovery interleavings. | Stale completion changes another epoch, or the measured budget remains inconclusive for promotion |
| FL-15 | Compare telemetry on and off with the same failure corpus. Correlate operation, stage, retry and outcome. Test exporter outage and inspect captured records for sensitive fields. | Changed decisions, exposed payload, missing mandatory audit or unbounded buffering |
| FL-16 | Rebuild the [module graph](compiler/README.md) after substituting or removing a provider. Test two tenants in one worker and reject cycles, ambiguous bindings and stale artifacts before serving. | Global request state, hidden discovery during execution or invalid graph activated |
| FL-17 | Run the [counterbalanced study](study.md) on tracing, changing and testing a rule. Report hidden-case correctness, elapsed time and files touched separately for people and agents. | Unsupported usability claim, pooled cohorts or a missed safety case |
| FL-18 | Apply the [competitive protocol](experience/README.md) to the same qualified profiles and publish raw runs, absolute budgets and uncertainty bounds. | Unmatched semantics, missed budget or inconclusive leadership evidence |
| FL-19 | Review the matrix, API ownership, compatibility, migration, opt-out and rollback with maintainers. Record promote, revise or retire for each profile. | Unresolved mandatory cell or missing review |

## Scope of promotion

A direct implementation stays available as a control. Isolate a failing binding and
replay its smallest counterexample before changing the design. Keep historical
benchmarks separate from measurements of the candidate. Leadership requires the
peer comparison even when internal non-regression passes. Any normative change
follows [the specification process](../../CONTRIBUTING.md) in a separate decision.
