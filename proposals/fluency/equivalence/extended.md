# FL-12B · What survives an adapter change?

Experimental extension of [FL-12](README.md) under [ADR-012](../../../adr/ADR-012-arfa-developer-experience.md).
The public API and ARFA 1.3 remain unchanged. The same generated operations,
input attributes, handlers and retention policy run against three bindings.
The [profiles](profiles.php) implement the existing Journal and Projects ports.
The original SQLite adapters run unchanged. KaririCode Database manages PostgreSQL
connections. A separate PDO connection checks committed state.

## Acceptance criteria

[The corpus](verify-b.php) checks every accepted decision and value, stage count,
version, errors and empty history. Rejected inputs MUST produce no run.
Each profile MUST satisfy the same expectations independently.

| Study | Discriminating inputs | Required evidence |
| --- | --- | --- |
| Sensor | 799 then 800 tenths, duplicate, changed duplicate, stale sample, gap, invalid temperature, recovery and recrossing | Only sequences 2 and 4 alert. Cursor 4 records 810 tenths. |
| Continuous consumption | A second device, 1,001 generated readings, stop at 1,000 | One transition at 501. The source still points at 1,000. Checkpoint and alert remain isolated by device. |
| Scoped edit | Injected actor or tenant, foreign editor, missing project, stale tab, successful edits in both tenants, access revoked at the current version | Project 7 ends at version 2 in each organization with different normalized slugs. Failed writes reveal no project details. |

The stream test checks pull behavior over a finite prefix. It cannot establish
a memory ceiling or end-to-end broker backpressure. The fixture retains alerts.

## Overlapping transactions

The [coordinator](sessions.php) holds a lock while separate [PHP workers](worker.php)
start independent PostgreSQL sessions. It observes a blocker for each backend
using pg_blocking_pids before releasing the transaction. Missing overlap fails
the experiment. A deadline bounds observation and a lock timeout bounds workers.

| Held lock | Participants | Required outcome |
| --- | --- | --- |
| Pending removal of the editor grant | One rename with matching version | The grant read waits under FOR SHARE and rechecks the deleted row. The slug stays blue-sky. |
| Transaction advisory lock for a new device | Two identical first readings | One alert, one duplicate and one persisted alert row |
| Buyer row | Two identical purchases | One paid, one replayed and exactly one debit |

All cooperating sensor writers must use the same advisory key. Hash collisions
can serialize unrelated devices. READ COMMITTED gives a fresh snapshot after
waiting. The wallet locks a provisioned buyer before checking the key.
These observations cover the stated schedules only.

## Confirmation loss

The harness suppresses the worker's result in two cases. A deferred PostgreSQL
constraint trigger aborts the first purchase at COMMIT. The worker verifies SQLSTATE
23514 and the fixture marker before exiting. In the second case COMMIT succeeds
and the worker exits without returning the receipt. The coordinator observes an
empty response in both cases. Each worker discards its connection on exit.

After the failed commit the independent ledger reads five books, 5,000 cents
and zero receipts. Two fresh attempts with the original identity resolve that
absence under the buyer lock. After a successful commit a new worker must return
the stored 2,500 cents without changing the remaining three books, 2,500 cents
or single receipt. The ledger serves as a test oracle. The operation itself
checks the receipt under lock on every retry.

This models a lost application response with a known terminal database outcome.
A network partition during COMMIT, an outstanding transaction, failover and
external effects remain open. A timeout alone cannot authorize a new key.

## Reproduction and cost

Follow the [base setup](README.md#reproduction). Use a disposable PostgreSQL 17
database with CREATE SCHEMA, PL/pgSQL and local process creation available.
The runner creates a random [private study schema](shared.sql) and drops it
on exit. The original checkout fixture restricts its search path to pg_temp.
Run from this directory.

```sh
php verify.php
php verify-b.php
php -d opcache.enable_cli=1 -d opcache.jit=off verify-b.php --bench > /tmp/fl12b.csv
python3 report.py /tmp/fl12b.csv
```

[The benchmark](bench.php) times one prepared telemetry flow call per reading.
One in ten readings crosses into hot. Each batch uses a new device, 100 warmups
and 500 timed calls. All results are checked outside the timer. Each of the six
profile orders occurs twice. [The report](report.py) validates the design and
returns medians of the twelve batch means and nearest-rank percentiles per profile.

| Profile | Mean µs | p95 µs | p99 µs |
| --- | ---: | ---: | ---: |
| Memory | 18.33 | 19.18 | 52.34 |
| SQLite in memory | 49.68 | 108.68 | 177.78 |
| PostgreSQL local socket | 850.85 | 1119.17 | 1551.71 |

[Batch statistics](samples.csv) come from one Linux PHP 8.4.27 CLI process with
OPcache enabled and JIT off, SQLite 3.46.1 and PostgreSQL 17.12 with synchronous
commit enabled. The measurement includes the chosen adapter, storage, locks and
commit, excluding connection setup, transport and queueing. Durability differs.
These figures cannot isolate dispatch overhead or qualify a competitive ranking.
CI checks correctness and sample structure. Timing is descriptive.
