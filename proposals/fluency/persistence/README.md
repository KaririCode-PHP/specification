# RFC F-04 · Data access and adapter substitution

Experimental 0.1. [ADR-010](../../../adr/ADR-010-order-persistence.md)
defines the decision. BCP 14 terms apply only to this candidate.
The ARFA and released specification versions remain unchanged.

## D1. Required capabilities

The subject is [orders.create.v1](../operation/README.md) and its
[status projection](../interaction/README.md). Only the composition root
selects a profile. A missing required capability MUST prevent activation.
An unsupported configured name MUST fail closed. No request field can
select a database. The fixture defaults to the original direct PDO path
only when the test variable is unset.

| Capability | Contract | Rejection condition |
| --- | --- | --- |
| Protected read | Bind verified tenant and actor, resource and operation version in one consistent snapshot | Unscoped lookup, stale authority or outage mapped to absence |
| Authority | Recheck the grant before reservation and on replay, hold it through the decision | Old authorization reused from receipt |
| Reservation | Unique scoped opaque key plus independent semantic fingerprint | Cross-actor collision, reprice on replay or silent payload substitution |
| Price | Read authoritative cents and keep price stable through first commit | Stale price or missing catalog silently defaulted |
| Atomic write | Receipt, order, event and required audit on one connection | Independent commits or zero effective rows |
| Recovery | Reopen under the same scope, key and version | New identity after loss of response |

A reader returns a projection, no visible record, or an operational
failure. Missing and unauthorized are deliberately indistinguishable to
the external status reader. A failure MUST propagate separately. The
writer MUST reserve before mutable reads. Under READ COMMITTED a contender
that loses ON CONFLICT fetches the committed winner in a fresh statement.
The reservation never authorizes a second write. A different digest
conflicts. A missing projection after conflict is an integrity failure.

One invocation owns the outer transaction. On rejection roll it back.
Commit only after checking every mandatory write. If confirmation fails,
surface uncertainty, discard the connection and reconcile. A failed
cleanup MUST NOT make the connection eligible for a pool. Neither savepoints
nor transaction nesting establish participation by a second connection.

## D2. Two implementations and one decision

[Ports and bindings](store.php) keep [createOrder](../operation/operation.php)
and [snapshot](../interaction/read.php) free of driver-specific SQL.

| Property | [Direct](direct.php) | [KaririCode Database](database.php) |
| --- | --- | --- |
| Connection | PDO | ConnectionFactory and Contract Connection |
| Transaction | PDO begin, commit and rollback | Database transaction and activity API |
| New order after reservation | Three statements, each checks affected rows | PostgreSQL data-modifying CTE chains RETURNING rows, final count must equal one |
| Fulfillment lookup | Left join | Correlated EXISTS |
| Failure | PDO exception | Database translation preserving driver cause |

Both use PostgreSQL 17 and the PDO PostgreSQL driver. These are distinct
access paths over a shared physical store. The result does not establish
engine portability. The CTE relies on PostgreSQL semantics and the exact
[F-02 schema](../operation/schema.sql). The F-03 receiver remains a
separate PDO consumer and the test oracle uses psql. No package API changed.

## D3. Qualification matrix

The source review uses [pinned component revisions](../review/catalog.csv).
Rows outside the two tested paths are design constraints awaiting tests.

| Component | Relevant surface | Proof still required |
| --- | --- | --- |
| Database | ReadWriteConnection routes sticky reads per request | Replica lag, reset and post-write read visibility |
| ORM | ADR-013 DatabaseConnection, ADR-002 transactional outbox | Same transaction through flush, audit and outbox, session disposal |
| Query | src/Database/Connection.php manages its own PDO transaction | Prove shared connection or implement the whole writer independently |
| NoSQL | ADR-016 describes Redis EXEC errors where sibling commands may succeed | Demonstrate equivalent rollback before admitting atomic writes |
| Cache | Tenant-aware, versioned derived projection only | Revoke while cached, stale revision, eviction after commit and outage |
| DataFlow | ADR-011 saves progress after sink flush | Crash between commit and checkpoint, deduplicate by stable row key |
| Tenancy | ADR-010 DatabaseConnectionHook | Activation and restoration under cancellation and worker reuse |

The authorization query in this fixture is application-level isolation.
It does not establish row-level security, connection-pool cleanup or
cross-fiber isolation. Prohibit unqualified cache and replica fallback
for grants, receipt reconciliation and conflict decisions.

## D4. Evidence

[Matrix](matrix.sh) runs [F-02](../operation/test.py) four times. In
each fresh schema an HTTP writer holds the new receipt while a CLI
contender blocks. PostgreSQL blocking relations establish the schedule.
The gRPC bridge then uses the contender's adapter after a price change.

| HTTP writer | CLI and unary replay | Local result |
| --- | --- | --- |
| Direct | Direct | Passed |
| Direct | Database | Passed |
| Database | Direct | Passed |
| Database | Database | Passed |

All combinations returned one matching projection, retained four matching
record counts and rejected conflicting input, revoked access and invalid
quantities. Distinct actors and tenants could reuse the key. Faults include
an audit constraint, a trigger silently suppressing insertion, a deferred
foreign key violation at commit and an exit after commit before encoding.
The first three left counts unchanged. A fresh process recovered the fourth
without repricing. A server-side deferred error is distinct from losing
the connection during COMMIT. The latter remains open.

Both profiles also passed the F-03 channel journey including revocation,
SSE resume and reconciliation. [Comparison](compare.php) checks rejection
of an unsupported cache binding, absent and foreign reads, a temporarily
renamed relation with underlying SQLSTATE 42P01, recovery on restoration,
cross-adapter receipt replay and 521 complete joined ledger entries.

### Timing observations

Linux, PHP 8.4.27, PostgreSQL 17.12, local socket. Compare two open
connections in one PHP process. Each case has two warmup blocks followed
by 24 alternating paired blocks of ten operations. Writes include the
shared preparation and commit. Reads call the scoped port. The following
values are median paired changes in batch mean elapsed time for Database
relative to direct PDO. Positive means slower.

| Case | [Run one](samples.csv) | [Run two](repeat.csv) |
| --- | --- | --- |
| New order | +17.39% | −27.22% |
| Replay | +6.72% | +2.13% |
| Status | −1.76% | −37.20% |

The create result reverses direction. Each arm keeps its own backend,
so backend scheduling and the adapter are confounded. SQL shape also
differs. No stable speed claim follows. Repeat with randomized backend
assignment, matched SQL and independent deployments before applying H12.
Keep replay cost visible alongside new writes.

### Reproduce

Follow the [F-03 setup](../interaction/README.md) with a disposable
cluster. Set PGHOST and PGUSER explicitly. Use the same PGPORT and
credentials for all processes. Set DATABASE to a checkout of
KaririCode-PHP/database at af19a3160d7b64c4fe8c0a27e9efd7f5d12f584b.
The lab loads its locked dependencies after the host mappings. A single
Composer dependency graph for an application release remains unqualified.

```sh
composer -d "$DATABASE" install --no-dev --no-plugins --no-scripts --no-interaction
PYTHON=/tmp/f02-lab/bin/python bash matrix.sh
python3 summary.py
python3 summary.py repeat.csv
```

Run in this directory. The harness requires a disposable postgres database
and permission to create schemas. It removes its generated schemas on exit.
The CLI benchmark emits CSV on stdout when run separately with php compare.php.
CI checks correctness on PHP 8.4 and 8.5. Timing thresholds are excluded.
