# FL-13 · One checkout over five channels

One authorized checkout produces the same purchase decision and committed
ledger changes whether it arrives by HTTP, CLI, WebSocket, batch or Redis
Streams. Every channel reuses the purchase operation. Each channel still
decides how it confirms completion: a Redis delivery ID identifies a
message, not the purchase.

The [FL-13 test](test.py) compares five bindings in a disposable SQLite
fixture under [ADR-007](../../../adr/ADR-007-interaction-models.md) and
[ADR-008](../../../adr/ADR-008-interaction-lifetime.md). It does not change
the released API or establish delivery guarantees for production.

## What the ecosystem already provides

The [pinned field guide](https://github.com/KaririCode-PHP/examples/tree/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide)
provides Basket attributes, the generated checkout, PriceBasket, Settle and Wallet.
[FL-12](../equivalence/README.md) varied the settlement binding. Here SQLite stays
fixed in a private file shared across processes. [Checkout](Checkout.php) binds
trusted identity and price per invocation. The operation sees three input fields
and has no HTTP, console, socket, batch or broker branch.

The [F-03 experiments](../interaction/README.md) already cover GraphQL, SSE,
WebSocket snapshots and a receiver for a different operation. Here a socket
carries a write. A read-only projection or an SSE cursor cannot authorize that write.
The [channel examples](https://github.com/KaririCode-PHP/examples/tree/cf755d20280e813f97f7f0379c4dbbd2da21a07e)
supply the locked KaririCode Console, HTTP and WebSocket dependencies.
Python drives real clients and Redis consumer groups in this lab.

## Binding contracts

All channels accept one flat JSON object per unit, at most 1,024 bytes and a
decoder depth of four. The lab uses PHP json_decode semantics, including last
value wins for repeated names. Duplicate-aware canonical signing is out of scope.
All tests run locally. A random bearer grant represents Ana. Every checkout
rereads the grant before invoking the flow. The credential travels outside
the order. The Redis fixture trusts its local producer and scopes the worker
to one buyer. Production needs verified producer authority and stream ACLs.

| Channel | Interaction and credential | Completion and demand |
| --- | --- | --- |
| [HTTP](http.php) | Framework HttpKernel and KaririCode HTTP, POST /orders, JSON, Authorization header | One response. Paid 201, replay 200, conflict 409, invalid 422, malformed 400, oversize 413, denied 401, storage failure 503. |
| [CLI](console.php) | KaririCode Console buy command, one JSON argument, process credential | One result on stdout. Success 0, data error 65, permission 77, temporary failure 75. |
| [WebSocket](socket.php) | KaririCode WebSocket text messages, handshake bearer, grant rechecked on each command | One reply per command in the tested lockstep session. Frames and messages capped at 1,024 bytes, buffered output at 4,096. Binary input has no effect. |
| [Batch](consume.php) | Ordered LF-delimited JSON with a trusted process credential | Flush each result before reading again. Stop with exit 75 after 100 records, lost authority, oversize or storage failure. Resume from the last confirmed item. Exit 74 on output failure. |
| [Redis Streams](broker.py) | One group delivery, worker credential and one PHP invocation per order | One outstanding delivery per consumer instance. Only paid or replayed permits XACK. Keep all other outcomes pending for explicit handling. |

The harness owns cancellation and process cleanup. HTTP and WebSocket client
waits are four seconds, worker calls five seconds, SQLite busy timeout one
second and the CI step three minutes. These limit the experiment. They cannot
interrupt a committed mutation. The byte bound applies to the checkout decoder.
Redis and the development HTTP server may buffer a complete message upstream.
The WebSocket handler performs synchronous SQLite work. Slow-client isolation,
distributed rate limits, network partitions and durable dead-letter policy
remain open for [FL-14](../roadmap.md).

## Read the results and failure checks

[The same five cases](test.py) run in order on a fresh ledger per binding.
An injected buyer and malformed input leave five books and 5,000 cents.
The first purchase consumes two books and 2,500 cents. Replay returns the
original amount. A changed quantity conflicts. Exactly one receipt survives,
with the normalized SKU and buyer, and Leo's balance stays intact.
Accepted inputs run two stages, finish at ARFA state version 3 and retain
no payload history.
The cross-channel case creates via HTTP and repeats via CLI and batch.

Additional controls revoke access on a live socket, inject a receipt failure,
and place a valid purchase beyond the batch credit limit. A second connection
checks the ledger. Redis tests inspect the pending list at each boundary.

1. Abort the receipt insert after the debit. Observe rollback and a pending message.
2. Remove the fault and reclaim the same delivery. Check the committed ledger
   before confirming. Refuse additional demand while the answer is outstanding.
3. Abandon the worker before XACK. Reclaim in a new worker, require replay,
   acknowledge once and check that the pending count reaches zero.
4. Deliver a conflict and require it to stay pending. The test then removes
   its private stream. Reclaim with zero idle time is confined to this schedule
   where the previous worker has already stopped.

## Reproduce

Use the examples checkout pinned in the [workflow](../../../.github/workflows/fluency.yml).
Set GUIDE to its absolute field-guide directory. Use PHP 8.4 or 8.5 with mbstring
and PDO SQLite, Composer 2, Python 3.12 in a virtual environment and a disposable
loopback Redis instance. FL13_PORT defaults to 6379. Run here.

```sh
for dir in "$GUIDE" "$GUIDE/../transports" "$GUIDE/../optional/websocket"; do
  composer -d "$dir" install --no-plugins --no-scripts --no-interaction
done
python3 -m pip install -r requirements.txt
python3 -B test.py
```

The local PHP 8.4.27 run used Redis 6.2.14. CI uses Redis 7.4. Both exercise
application redelivery before acknowledgement. Broker restart durability,
exactly-once network delivery and comparative performance require other evidence.
