# FL-14 · Bounded checkout recovery

Experimental profile under [ADR-012](../../../adr/ADR-012-arfa-developer-experience.md)
and the [fluency roadmap](../roadmap.md). No change to the released API.
The [FL-13 checkout](../protocols/Checkout.php) keeps its transport contract.
A separate dispatch method lets the recovery boundary see the original cause
before transport mapping. The generated ARFA stages, Basket attributes, pricing,
wallet and receipt key stay unchanged.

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

[The Redis experiment](delivery.py) starts a persistent PHP worker with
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
and 8.5. Run here with disposable Redis on loopback.

```sh
composer -d "$BREAKER" install --no-dev --no-plugins --no-scripts
php verify.php
python3 -B delivery.py
python3 report.py
python3 report.py repeat.csv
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
python3 report.py /tmp/fl14.csv
python3 report.py /tmp/fl14-repeat.csv
```

| Timed calls per batch | Profile | Mean µs | p95 µs | p99 µs |
| --- | --- | ---: | ---: | ---: |
| [500](samples.csv) | Direct | 239.38 | 361.42 | 498.34 |
| 500 | Guarded | 257.66 | 365.01 | 635.36 |
| [2,500](repeat.csv) | Direct | 235.93 | 345.50 | 517.11 |
| 2,500 | Guarded | 247.79 | 352.23 | 504.17 |

[The report](report.py) gives medians of batch statistics. Median paired
mean latency increased 9.17% then 6.97%. The p99 direction changed. Keep
performance parity open and the profile opt-in. Each run uses one process.
No peer ranking or release admission follows from this measurement.

## Limits

The deadline controls retry admission. It cannot cancel synchronous PHP or
guarantee an end-to-end response time. A late success remains a success.
The separate read-only reconciliation can add time outside the write budget.
The harness bounds each worker response wait at four seconds. Local slots
and circuit state do not survive worker restart. A missing receipt requires
operator reconciliation. Redis failover, durable operator workflows, shared
bulkheads, provider charges and partitions during commit remain open.
