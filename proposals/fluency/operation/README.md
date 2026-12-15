# RFC F-02 · Operation boundaries and capabilities

Candidate 0.1. Experimental companion to [F-01](../README.md) and
[ADR-006](../../../adr/ADR-006-operation-boundaries.md). BCP 14 terms apply
only to this proposal. No changes to ARFA 1.3 or specification 4.6.2.

## O1. Contract

An operation declares its version, trusted scope, input, decision,
required effects, durable result and failure policy. The domain MUST NOT
branch on transport status. A channel translates an outcome to its native
representation. Transport success does not establish durable completion.

| Profile | Required capability | Reject before serving |
| --- | --- | --- |
| Pure calculation | Deterministic values and explicit dependencies | Implicit I/O in a processor |
| Protected read | Current authorization and declared freshness | Unavailable mapped to absent |
| Durable command | Scoped uniqueness, atomic write, replayable result and mandatory evidence | Independent commits or volatile deduplication |
| Delivery | Stable event identity and durable receiver deduplication or explicit reconciliation | Blind retry of an uncertain unsafe effect |

An application MUST bind each required capability to an owner and a
conformance test. A missing proof blocks qualification of that deployment.
A method name alone cannot prove transaction participation. Only the
specific PostgreSQL command below has been exercised here. The profile
table is a design constraint, not a runtime capability registry.

## O2. Identity and decision

For orders.create.v1 the logical key K is the tuple of authenticated
tenant, actor, operation version and SHA-256 of the opaque request key.
Authorization MUST precede receipt access on every attempt. Recheck the
grant in the transaction and hold it stable through the decision. Do not
derive tenant authority from user-controlled command fields.

In this fixture the key is 1–64 lowercase ASCII letters, digits or hyphens.
The command has exactly sku and quantity. SKU is 1–32 uppercase ASCII
letters, digits or hyphens. Quantity is a JSON integer 1–100. Reject
coercion. The fingerprint D is SHA-256 of the UTF-8 bytes of the version
name, SKU and decimal quantity in that order, separated by a single LF
with no final LF. Price is mutable catalog data and excluded from D.
The adapter owns wire ambiguity checks before mapping to these values.
The lab uses PHP JSON decoding and does not detect duplicate JSON keys.

The first successful commit fixes the order ID and total in BRL cents.
The receipt references that immutable projection. Keep it stable for the
entire advertised replay window. The lab retains all rows until teardown.
Production retention MUST cover the retry and redelivery horizons and
define expired-key behavior before pruning. A version change creates a
distinct key space and requires an explicit retry migration policy.

## O3. State transitions

| From | Event or condition | Result |
| --- | --- | --- |
| Received | Missing or revoked grant | Denied without receipt lookup |
| Authorized | Invalid command, accumulated error or invalid key | Invalid without claim |
| Prepared | Existing K, different D | Conflict, unchanged records |
| Prepared | Existing K, equal D | Authorized replay of original projection |
| Prepared | K reserved by another transaction | Wait within budget, then resolve or report uncertainty |
| Reserved | Missing SKU | Roll back reservation and return missing |
| Reserved | Audit, outbox or order write fails | Abort transaction, no partial publication |
| Reserved | All required records commit | Accepted, delivery pending |
| Commit attempted | Connection fails before confirmation | Uncertain, reconcile under the same K and D |
| Committed | Encoding or reply lost | Reauthorize and recover original projection |
| Delivery pending | Receiver commits but acknowledgement lost | Repeat by event identity when safe, otherwise reconcile |

The linearization point of a new order is the database commit. At every
committed snapshot for K, the counts of receipts, orders, required audit
rows and creation events attributable to K MUST equal either (0,0,0,0)
or (1,1,1,1). A rejected attempt MUST NOT add a record. Two concurrent
attempts may return the same ID. They MUST NOT create two orders.
These invariants assume the sole writer follows this contract. Foreign
keys alone cannot guarantee that every parent has all children.

No external call belongs inside this transaction. Optional telemetry loss
MUST NOT reverse a committed order. Persist required audit atomically.
Consumers MUST distinguish accepted from delivered. A receiver may commit
at most one local fulfillment per event. Cross-system exactly-once execution
is outside the claim. One owner controls retries per effect. Bound waits,
propagate remaining time and log phase and outcome without raw identifiers.
End-to-end cancellation and telemetry isolation are open in this fixture.

## O4. Reference experiment

[Operation](operation.php) uses the pinned KaririCode Preparation, Flow
and StatePipeline to validate values and compute D. OrderInput checks
wire types before the attribute validator applies the SKU pattern and
quantity range. IdentifyOrder computes the fingerprint after construction. PDO READ COMMITTED
and [schema](schema.sql) provide the reservation and atomic write.
A new statement after ON CONFLICT DO NOTHING reads the committed winner.
The first writer holds a shared lock on the price row. Replays bypass
pricing. The [edge](edge.php) uses synthetic credentials on loopback.
The [test](test.py) uses an actual HTTP listener, distinct CLI processes
and a JSON unary gRPC loopback bridge to PHP. This is a transport harness.
It does not qualify the KaririCode gRPC server, a production identity
provider, row-level security or an external broker.

| Claim | Injection and oracle | Local result |
| --- | --- | --- |
| O4.1 | Hold orders table against inserts. Observe HTTP waiting on the gate and CLI waiting on HTTP through pg_blocking_pids. Release and compare projections and four counts | Passed |
| O4.2 | Change price from 1250 to 1600. Unary replay returns 2500 for two units. Changed quantity and unknown credential yield ALREADY_EXISTS and PERMISSION_DENIED | Passed |
| O4.3 | Reject conflict, boolean quantity, absent SKU, unknown token and revoked grant. Other actor or tenant can independently use the key | Passed |
| O4.4 | Force an audit constraint failure after order and outbox insertion. Confirm all four counts remain unchanged | Passed |
| O4.5 | Exit after commit before reply. Change price to 2000. Fresh process returns 3200 with unchanged counts | Passed |
| O4.6 | Commit local fulfillment twice before acknowledging. Verify a single matching event | Passed |

A generic infrastructure failure is conservatively surfaced as uncertain
by the test edge. O4.4 independently verifies rollback. O4.5 injects a
lost reply after a known commit. It does not sever the database connection
during COMMIT. Distinguish these faults in subsequent experiments.

### Reproduce

Use the pinned framework and examples checkouts and Composer installs from the
[F-01 setup](../evidence.md). From this directory use a disposable
PostgreSQL 17 cluster with database postgres, schema creation permission,
psql on PATH, PHP CLI with pdo_pgsql and Python 3.12. Set PGHOST, PGUSER
and local authentication for both clients. The harness creates and drops
only its randomly named schema. It starts listeners on loopback.

```sh
python3 -m venv /tmp/f02-lab
/tmp/f02-lab/bin/pip install -r requirements.txt
/tmp/f02-lab/bin/python test.py
```

Local evidence used PHP 8.4.27 and PostgreSQL 17.12 on Linux. CI repeats
the contract on PHP 8.4 and 8.5. The schedule forces HTTP to win. Reverse
the winner, exercise simultaneous rollback and crash during COMMIT, add a
second persistence adapter, test real delivery and measure H12 before
promotion. No performance or public syntax inference follows from this run.
