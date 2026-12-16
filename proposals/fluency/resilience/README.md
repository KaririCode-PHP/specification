# FL-14 · Bounded checkout recovery

If checkout commits but the caller loses the response, recovery looks up
the original receipt without starting another payment. A retry is allowed
only when the fixture can distinguish a rolled-back SQLite busy error from
an unconfirmed storage outcome.

This example applies the [fluency roadmap](../roadmap.md) and
[ADR-012](../../../adr/ADR-012-arfa-developer-experience.md) to the
[FL-13 checkout](../protocols/Checkout.php). It preserves the generated
ARFA operation, Basket attributes, pricing, receipt key and transport
contract. The recovery policy is experimental; the released API is unchanged.

## What to look for

| Scenario | Observable result | Evidence |
| --- | --- | --- |
| SQLite lock after a known rollback | Retry within the attempt and time limits. If the grant is revoked meanwhile, deny the retry. | [PHP tests](verify.php) |
| Commit succeeds; response is lost | Read the original receipt on a fresh connection; confirm only the matching delivery. | [Redis integration](delivery.php) |
| Receipt is absent or the retry cannot determine the outcome | Leave the delivery pending. A read-only lookup does not initiate a debit. | [Redis integration](delivery.php) |
| An older call finishes during recovery | Keep the current circuit state or probe unchanged until the current attempt resolves. | [PHP interleaving test](verify.php) |

## Composition and ownership

Read [the worker](worker.php) for the complete composition. Construct one
[policy](Policy.php) per protected dependency per worker. Bind an immutable
[purchase](Purchase.php) per invocation. An attempt creates a fresh SQLite
connection and flow, rereads the grant and runs preparation again. A retry
never resumes at the debit stage. The policy retains no buyer or request data.
No payload history is enabled.

| Mechanism | Decision | Counterexample that blocks promotion |
| --- | --- | --- |
| Retry | Only SQLite BUSY (driver code 5) after the wallet has unwound and PDO reports no active transaction. Three calls total including the first. | Retrying a generic transport error, denial or unconfirmed commit |
| Backoff | Delegate full jitter to KaririCode Database. Draw an integer from zero through min(cap, base × 2^(attempt − 1)) ms. Worker base 5, cap 20. | A delay above the ceiling or a new attempt after expiry |
| Deadline | A monotonic 150 ms admission budget includes waits. Cap SQLite busy timeout at the smaller of 10 ms and remaining admission time. | Starting another attempt after an oversleep |
| Circuit | Use KaririCode CircuitBreaker manual permits. Four counted attempt failures open the circuit for five seconds. Admit one recovery probe. Release unused permits on input rejection. | A malformed request heals an open dependency or a second probe gets through |
| Bulkhead | Reserve one local slot across attempts and waits. Saturation rejects immediately. Release in finally. | A suspended call consumes another dependency's slots |
| Idempotency | Keep the original buyer, key, normalized SKU and quantity. A changed intent conflicts. | Second debit or replacement of the original amount |
| Recovery | Query the receipt on a fresh query-only connection through the same preparation and grant check. Absence stays unknown. | A reclaimed delivery silently initiates a write |
| Dead letters | Check pending owner and delivery count. Append source ID and reason before acknowledging a terminal input error. | Stale confirmation or losing a delivery when the destination fails |

The [KaririCode retry contract](https://github.com/KaririCode-PHP/contract/blob/main/src/Resilience/RetryPolicy.php)
separates classification and delay. The [Database implementation](https://github.com/KaririCode-PHP/database/blob/af19a3160d7b64c4fe8c0a27e9efd7f5d12f584b/src/Resilience/TransientFailureRetryPolicy.php)
supplies delay only. A connection loss can hide a committed payment.
The [breaker](https://github.com/KaririCode-PHP/circuit-breaker/tree/94865679984610bd3b5db0cd6eb5965cf7aa54b0)
uses local state. Business refusals with a successful ledger call count as
healthy storage. Invalid input and missing authority give no health evidence.

## Confirmation and recovery

[The Redis experiment](delivery.php) starts a persistent PHP worker with
one outstanding request. The coordinator reclaims only after the earlier
invocation has returned or its worker has stopped. A new worker receives
the same purchase after a lost response. Recovery MUST remain read-only.

| Observation | Redis action |
| --- | --- |
| Paid or matching persisted receipt | Acknowledge the current delivery |
| Invalid, malformed, oversize or conflicting intent | Write a dead-letter reference and acknowledge |
| No receipt, denied, open, saturated, deadline, exhausted, infrastructure failure or any other result | Leave pending for explicit investigation |

[The settlement script](settle.lua) serializes the ownership check and
settlement on one Redis instance. A second settlement finds no pending entry.
A failed append prevents XACK. Redis scripts do not roll back prior writes
after a later error. Consumers of the dead-letter stream must deduplicate by
source stream and ID. The source must outlive investigation because the
dead-letter entry intentionally omits credentials and order data.
A process failure during lookup also leaves the delivery pending.

## Reproduction

Use the [FL-13 setup](../protocols/README.md#reproduce) and the DATABASE
checkout from [FL-12](../equivalence/README.md#reproduction). Point BREAKER
to the circuit-breaker revision above. The [workflow](../../../.github/workflows/fluency.yml)
pins both dependencies and runs the following correctness checks on PHP 8.4
and 8.5. From `proposals/fluency/resilience`, run on Linux with PHP CLI, PDO SQLite,
ext-redis and a disposable Redis on loopback. This experiment does not need Python.

```sh
composer -d "$BREAKER" install --no-dev --no-plugins --no-scripts
php verify.php
php delivery.php
php report.php
php report.php repeat.csv
```

[The PHP test](verify.php) holds an independent writer lock, advances a
test clock, revokes a grant between attempts, aborts receipt insertion and
suspends fibers at admission. The final ledger must have one receipt, three
books and 2,500 cents. Redis controls include an invalid destination type,
an abandoned response after commit, a stale ticket with the same consumer
name and an absent receipt after rollback. The test removes its private keys.

## Healthy replay cost

[The benchmark](bench.php) times a successful lookup of an existing purchase
via the same attempt with or without the policy. Each call includes grant
verification, fresh connection, preparation, ARFA execution and SQLite access.
Seed one payment, alternate order over twelve pairs and warm 100 calls per
batch. Verify each result outside the timer and check the final ledger.
Run separately from CI using PHP 8.4.27 CLI on Linux with SQLite 3.46.1.

```sh
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php 500 > /tmp/fl14.csv
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php 2500 > /tmp/fl14-repeat.csv
php report.php /tmp/fl14.csv
php report.php /tmp/fl14-repeat.csv
```

| Timed calls per batch | Profile | Mean µs | p95 µs | p99 µs |
| --- | --- | ---: | ---: | ---: |
| [500](samples.csv) | Direct | 239.38 | 361.42 | 498.34 |
| 500 | Guarded | 257.66 | 365.01 | 635.36 |
| [2,500](repeat.csv) | Direct | 235.93 | 345.50 | 517.11 |
| 2,500 | Guarded | 247.79 | 352.23 | 504.17 |

[The report](report.php) gives medians of batch statistics. Median paired
mean latency increased 9.17% then 6.97%. The p99 direction changed. Keep
performance parity open and the profile opt-in. Each run uses one process.
No peer ranking or release admission follows from this measurement.

## FL-14B · Local policy experiment

The default stays on the full breaker. The optional profile uses the
pinned breaker's public `CircuitStateMachine` and keeps the current
immutable snapshot in each policy, scoped to one cooperative worker. Transitions do not suspend; the
epoch captured at admission stays on the attempt's stack across a
suspension. This profile does not provide a shared or durable state
store, compare-and-set across workers, or the full breaker's telemetry.
It uses a local monotonic clock at millisecond precision for both the
cooldown and admission budget. It is not an alternative for distributed
coordination.

Both profiles run the PHP checks for retry, grant revalidation, deadline,
bulkhead, replay and read-only recovery. The new deterministic fiber
interleaving verifies that an earlier completion cannot change either an
open circuit or an outstanding recovery probe. The Redis delivery entry
point checks both profiles, with separate temporary keys for each. Neither profile
changes the checkout contract or the released framework API.

```sh
php verify.php
php delivery.php
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php 500 compare > /tmp/fl14b-500.csv
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php 2500 compare > /tmp/fl14b-2500.csv
php report.php /tmp/fl14b-500.csv /tmp/fl14b-2500.csv
```

The comparison adds the local profile without changing the direct or
standard guarded paths. All six execution orders occur twice across
twelve paired blocks. For the checkout comparisons, fresh grant and SQLite
connection checks remain inside every timed path. The optional policy-only
control uses the same constant reply for all profiles and excludes I/O.
The script checks the result and SQLite ledger, and the report shows
paired changes in batch mean, p95 and p99. The 2% median paired mean
target is exploratory; do not use the benchmark to enable the profile
by default or infer parity from one run.

### FL-14B evidence (2026-12-15)

Linux x86_64 cloud worker, PHP 8.4.28 CLI, SQLite 3.46.1, OPcache on,
JIT off, one process per run, no dedicated CPU affinity. Numbers are
medians of paired changes in the batch mean, not ratios of medians.

| Replay sample | Guarded vs direct | Local vs direct | Local vs guarded |
| --- | ---: | ---: | ---: |
| [fl14b-500.csv](evidence/fl14b-500.csv) | +7.30% | +1.75% | -4.87% |
| [fl14b-2500.csv](evidence/fl14b-2500.csv) | +7.49% | +2.24% | -5.27% |
| [fl14b-2500-repeat.csv](evidence/fl14b-2500-repeat.csv) | +6.47% | +4.13% | -2.93% |

The [I/O-free control](evidence/fl14b-policy-only.csv) measured median batch means
of 5.32 μs (standard) and 0.77 μs (local), a
85.63% reduction in paired batch means. This is
wrapper cost, **not** application speedup. Reproduce with
`bench.php 100000 policy-only` and inspect paired p95/p99 with `report.php`.

The 2% exploratory mean target was not consistent across runs. Keep performance admission open.
The default remains unchanged; this experiment does not claim parity
or qualify the profile for production.

The regression passed on both profiles with the pinned dependencies,
including Redis 8.0.2 delivery checks. A disposable negative control
confirmed that the test rejects an incorrect completion epoch.
PHP 8.5 and an independent runner were not exercised here.

## Limits

The deadline controls retry admission. It cannot cancel synchronous PHP or
guarantee an end-to-end response time. A late success remains a success.
The separate read-only reconciliation can add time outside the write budget.
The harness bounds each worker response wait at four seconds. Local slots
and circuit state do not survive worker restart. A missing receipt requires
operator reconciliation. Redis failover, durable operator workflows, shared
bulkheads, provider charges and partitions during commit remain open.
