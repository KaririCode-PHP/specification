# FL-12 · One checkout, three settlement adapters

Experimental profile under [ADR-012](../../../adr/ADR-012-arfa-developer-experience.md).
The [research plan](../roadmap.md) records the remaining gates. This experiment
adds no framework API or normative requirement.

## Hypothesis and boundary

For provisioned buyers Ana and Leo in one store, changing only the settlement
binding MUST preserve the observable checkout result for the ordered corpus below.
The composition root owns the connection and trusted buyer. Request fields cannot
select a driver or supply identity. Preparation, attributes, generated stages,
pricing, settlement handler and retention policy come from the same
[FL-11 source](https://github.com/KaririCode-PHP/examples/tree/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide).
No second builder, repository interface or runtime discovery is required.

[Settlement](https://github.com/KaririCode-PHP/examples/blob/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide/src/Commerce/Settlement.php)
already expresses the effect. [F-04](../persistence/README.md) proves a different
order operation with direct PDO and KaririCode Database. Reuse its connection
factory for PostgreSQL. The FL-11 wallet remains the SQLite control.
An ORM or asynchronous transport would need separate qualification.

| Binding | Evidence in this profile | Excluded guarantees |
| --- | --- | --- |
| [Memory](MemoryWallet.php) | Sequential decisions and state in one object | Durability, transaction failure and contention |
| SQLite | Original wallet on one in-memory database, receipt trigger abort | Process restart and multiple writers in this run |
| [PostgreSQL](PostgresWallet.php) | KaririCode Database, READ COMMITTED, buyer row lock, conditional reservation and receipt constraint | Cross-session contention, recovery and replication |

## Executable acceptance criteria

[verify.php](verify.php) compares every binding with explicit expectations after
each call. Start with five books, Ana at 5,000 cents, Leo at 100 and no receipts.
The request key is scoped to a buyer. The fingerprint uses normalized SKU and units.
A catalog change cannot alter a recorded amount.

| Calls | Expected observation |
| --- | --- |
| 1–2 | Injected buyer and zero quantity reject before a run. All four counters stay unchanged. |
| 3 | Two books at 1,250 cents produce paid for 2,500. Three books and 2,500 cents remain for Ana. |
| 4–5 | Normalized repeat after repricing and after catalog removal returns the original amount twice. |
| 6 | Leo reuses the key. Insufficient funds leave both balances, stock and the one receipt intact. |
| 7–8 | Changed quantity and changed SKU each conflict on the original key. |
| 9–10 | A new key with unknown SKU or insufficient stock leaves no receipt. |
| 11 | Reuse that new key for two books. One book remains, Ana has zero, Leo has 100 and two receipts exist. |

Every accepted input MUST execute two stages and finish at version three with
empty errors and disabled history. Before the sequence, each SQL profile forces
the receipt insert to fail after reservation and debit. Require a flow failure
with the driver cause (SQLite SQLSTATE 23000, PostgreSQL 23514) and the initial
snapshot before the next attempt. Only a confirmed commit permits paid.
A connection or commit failure outside this schedule terminates the experiment.
Never infer rollback from a missing acknowledgement.

## Reproduction

Use PHP 8.4 or 8.5, mbstring, both PDO drivers, Composer 2 and a disposable
PostgreSQL 17 database named postgres with temporary table privileges.
Set PGHOST, PGPORT, PGUSER and PGPASSWORD for that instance. From this directory
point GUIDE to the field-guide folder at the linked examples commit and DATABASE
to KaririCode-PHP/database at af19a3160d7b64c4fe8c0a27e9efd7f5d12f584b.

```sh
composer -d "$GUIDE" install --no-plugins --no-scripts
composer -d "$DATABASE" install --no-dev --no-plugins --no-scripts
composer -d "$GUIDE" test
php verify.php
```

The [CI matrix](../../../.github/workflows/fluency.yml) pins both checkouts.
The local PHP 8.4.27 run with SQLite 3.46.1 and PostgreSQL 17.12 passed the
33 sequential checks and both injected failures. The SQL snapshots use the
same session. No independent durability or speed claim follows. The separate
[SQLite contention test](https://github.com/KaririCode-PHP/examples/blob/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide/tests/contention.php)
covers selected two-connection schedules only. [FL-12B](extended.md) extends the
corpus to telemetry, tenant-scoped edits and multi-session PostgreSQL.
