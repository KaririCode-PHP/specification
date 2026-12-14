# RFC F-03 · Protocol independence and interaction models

Experimental candidate 0.1, following [F-02](../operation/README.md).
BCP 14 terms apply within this proposal. No change to ARFA, the released
standard, support levels or public PHP signatures.

## I1. Separate meaning, conversation and encoding

An operation owns its version, trusted scope, decision and effect boundary.
An interaction owns ordering, cardinality, deadlines and completion.
A protocol adapter owns framing, negotiation, credentials and native errors.
[ADR-007](../../../adr/ADR-007-interaction-models.md) defines substitution.

A binding MUST name the operation, model, transport, credential source,
input bounds, cancellation owner, durable boundary and outcome mapping.
It MUST reject an unsupported required capability before serving.
A GraphQL mutation can carry a unary command. A subscription also needs
stream rules. The six profiles below overlap. Each applicable rule holds.

| Profile | Unit and order | Completion evidence | Recovery and limits |
| --- | --- | --- | --- |
| Unary | One decision per invocation | Caller receives one answer or status remains unknown | Propagate deadline, replay writes under F-02 identity |
| Query or mutation | Selected fields, ordered mutation roots | Inspect data and field errors even on HTTP 200 | Bound query work, replay each write independently |
| Server stream | Ordered events per resource and epoch | Consumer processes a complete event | Resume from confirmed cursor, resync across gaps |
| Duplex | Independent ordered directions per session | Application acknowledgement per correlated message | Bound both queues, reauthorize, reconnect explicitly |
| Message delivery | Stable event per destination, partition order only if declared | Receiver commits before acknowledgement | Redeliver under same identity, isolate poison events |
| Batch | Stable input revision and record index | Durable row decision and checkpoint | Resume at committed boundary, reject changed input identity |

For the same authorized scope, operation version and immutable revision,
normalize each native projection to its business fields. These MUST agree
where the selection overlaps. Different snapshots can legitimately differ.
Creation and status are separate operations correlated by order ID. Never
reuse a request ID, connection, sequence number or tenant supplied in a
payload as proof of authority. Recheck access before protected reads,
replays and messages. Revoke future access without erasing past effects.
A failed read MUST NOT be presented as confirmed absence.

## I2. Lifetime and flow control

[ADR-008](../../../adr/ADR-008-interaction-lifetime.md) owns lifecycle.
Each binding MUST declare maximum message size, unsent bytes, in-flight
work, deadline and cleanup owner. On saturation pause demand or terminate
with documented recovery. A lossy policy requires an explicit replaceable
snapshot contract. Never silently discard commands. Constrain producers
before allocating large outputs. A post-enqueue sweep alone cannot bound
peak memory.

| Transition | Required behavior |
| --- | --- |
| Open to active | Validate identity, requested scope and initial credit |
| Active to saturated | Stop admission or isolate the slow peer |
| Saturated to active | Resume only after capacity returns |
| Any live state to closing | Stop new work on cancellation, deadline, revocation or failure |
| Closing to closed | Release subscriptions, timers and scoped resources once |
| Closed to closed | Ignore late callbacks. Reconnect as a fresh authorized session |

Use monotonic remaining budgets. A client timeout during commit leaves the
caller uncertain. A post-commit disconnect cannot roll back the order.
Recovery uses the original command key. A server that cannot propagate
cancellation to a driver MUST declare that limitation. Count terminal
outcomes once per interaction and attempts separately. Emit bounded phase,
model and outcome labels. Exclude keys, cursor contents and credentials.

## I3. Progress and recovery

[ADR-009](../../../adr/ADR-009-interaction-progress.md) separates local
writes, peer observation and durable confirmation. For a contiguous stream
from zero, confirmed ≤ completely received ≤ emitted. Advance a checkpoint
only after processing the full contiguous prefix. When confirmation can
be lost, consumers MUST tolerate duplicates. A cursor outside its scope,
retention or epoch MUST trigger explicit rejection or resynchronization.
Never interpret an untrusted cursor as authorization or delivery evidence.

The lab reconstructs two immutable milestones from receipt and fulfillment.
IDs are unique within the disposable database and never reused in that
lifetime. Production reuse requires an epoch. An SSE cursor is the order ID
and ordinal joined by a hyphen. Zero requests the full prefix. A pending
tail returns a 200 comment to permit reconnection. HTTP 204 ends delivery
only after the terminal cursor. A future or foreign cursor yields 409.
Last-Event-ID tracks browser progress. Applications needing durable effects
must persist their own processed position.

## I4. Executable evidence

[Journey](journey.py) runs a loopback HTTP server, a separate KaririCode
WebSocket server and PHP CLI processes on one disposable PostgreSQL schema.
The [router](router.php) delegates creation to F-02. All protected views
share [one scoped read](read.php). Synthetic tokens are test data only.
The [WebSocket harness](socket.php) adapts the MIT licensed
[examples server](https://github.com/KaririCode-PHP/examples/blob/9fb03265a75c7a73cf6811682a6359e2c9108646/optional/websocket/server.php).
The overflow probe is synthetic and must never be exposed in production.

| Check | Injection and observed result | Scope |
| --- | --- | --- |
| I4.1 | Create by HTTP. GraphQL and WebSocket agree on ID, 2500 cents and accepted. SSE emits milestone 1 | Persisted GraphQL query, polled duplex snapshots |
| I4.2 | Foreign tenant, tenant override and revoked grant expose no protected order | GraphQL null, SSE 404, socket status 404. Checked between operations |
| I4.3 | Future and wrong-resource cursors rejected. Pending reconnect emits no data. Resume after 1 emits only 2. Terminal resume ends | Two milestones, no arbitrary history |
| I4.4 | Interrupt worker after receiver commit. Views show fulfilled while ack is false. CLI replay confirms one effect then idle | PostgreSQL outbox as work queue, one destination, no external broker |
| I4.5 | Inject 4097 output bytes against 4096 threshold. Peer drops without close frame. Second peer continues. Oversized input closes with 1009. Zero active after stop | Threshold crossing, no sustained slow network test |
| I4.6 | Exhaust all 108 reachable states and 648 transitions of a four-item, two-slot, three-tick session | [Reference model](lifecycle.py), explicit ticks and idealized cancellation |
| I4.7 | Independent pinned batch crashes after write 153, retains 100, resumes 9900 and writes zero on replay | SQLite and one file, separate from the order |
| I4.8 | Pinned quote exercises six cases across HTTP, CLI, unary gRPC and GraphQL mutation | JSON bridge, separate from the status query |

The model checks monotonic confirmation, terminal absorption, cleanup,
credit and expiry. It does not prove scheduler fairness, driver interruption
or bounded memory of the PHP runtime. The WebSocket example intentionally
uses synchronous PDO. Slow database calls can stall other sessions.
No gRPC streaming, subscription server, distributed checkpoint, independent
broker, production tracing or multi-worker isolation is qualified here.

### Cost probe

[cost.php](cost.php) compares the same authorized snapshot directly and
through the GraphQL schema and executor. Both open a fresh PDO connection.
Two warmup blocks, 21 alternating measured pairs, five reads per arm per
block. Median of paired percentage changes in mean microseconds per read
was +6.16% in [run one](observations.txt) and +6.62% in
[run two](observations-2.txt). The second run adds the overflow exercise
on a separate socket before the journey. Neither includes network latency
for the measured reads. These noisy local samples do not isolate schema
cost or establish service throughput. Compare cached immutable schema
construction with request-scoped resolvers before any optimization.
Keep H12 open.

### Reproduce

Use the [F-02 setup](../operation/README.md) including a disposable cluster
and the pinned Framework. Enable pdo_sqlite and mbstring. Set EXAMPLES to
the checkout of KaririCode-PHP/examples at
9fb03265a75c7a73cf6811682a6359e2c9108646. From this directory run on Linux
with PHP 8.4 or 8.5 and Python 3.12. Local measurements used PHP 8.4.27
and PostgreSQL 17.12. CI runs checks on both PHP branches.

```sh
for dir in transports optional/sse optional/websocket optional/batch; do
  composer -d "$EXAMPLES/$dir" install --no-plugins --no-scripts --no-interaction
done
/tmp/f02-lab/bin/pip install -r "$EXAMPLES/optional/websocket/requirements.txt"
python3 lifecycle.py
/tmp/f02-lab/bin/python journey.py
(cd "$EXAMPLES/optional/batch" && python3 test.py)
(cd "$EXAMPLES/transports" && /tmp/f02-lab/bin/python test.py)
```
