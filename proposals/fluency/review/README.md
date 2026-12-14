# Before F-02 · Review of the KaririCode ecosystem

Architecture study for [F-01](../README.md). No new API, dependency,
conformance level or production approval. The proposed next experiment
is one durable operation across boundaries. Defer the vocabulary decision
until a reader can locate authority, effects, recovery and cost in that operation.

## Evidence and confidence

[Catalog](catalog.csv) pins 56 public repositories. Paths below are relative
to the named checkout at that revision. The 51 root Composer manifests
declare 94 direct internal production requirements. This graph is acyclic.
42 require contract and 38 require exception. A change to either needs a
reverse-dependency compatibility run. Suggestions are optional. ORM suggests
kariricode/data-flow while dataflow declares kariricode/dataflow. Verify the
intended package before generating installation guidance.

This census covers root manifests and file counts. Nested applications,
test dependencies, indirect calls, versions and runtime configuration are
outside the graph. Review of implementation concentrated on the paths below.
A listed adapter has no implied operational certification.

Run from this directory with the F-01 [lab setup](../evidence.md).
The optional second invocation reads git objects from sibling repositories
named as in the catalog. CI checks the graph and both characterization probes.
A changed probe requires review of the observation, not preservation of a defect.

```sh
python3 check.py
python3 check.py "$CHECKOUTS"
php observer.php
php retention.php
```

### Repeated during review

Linux x86_64, PHP 8.4.27. Use examples at
[9fb0326](https://github.com/KaririCode-PHP/examples/tree/9fb03265a75c7a73cf6811682a6359e2c9108646)
with each fixture's own locked dependencies. Follow the local README
for setup. Use a disposable PostgreSQL cluster. These are separate experiments.

| Path in examples | Observed | Limit |
| --- | --- | --- |
| framework-orders/tests.php, quote-test.php, outcomes-test.php | Four requests, input and outcome checks passed | Example write barrier |
| transports/test.py | Six business cases over CLI, HTTP, unary gRPC and GraphQL passed with grpcio 1.76.0 | JSON bridge, fixed GraphQL document, local credentials |
| starter/postgres/test.php, T-14 and T-15 | PostgreSQL 17.12 tenant, rollback and conflict checks passed. 10,000 sequential requests including 953 aborted | PDO and local cache. No concurrent worker proof |
| Same suite, T-16 | Ten vectors, concurrent replay, rollback, encoding recovery, tenant A 5/5, tenant B 0/1 deliberately pending, one redelivery | Local fulfillment table |
| Same suite, T-17 | Recovery in three attempts, unsafe call once, open circuit zero attempts, slow target exhausted three | Local stub and process-local breaker |
| optional/batch/test.py | 9,900 further writes after restart, zero on full replay | Single SQLite writer and identical input |

[KC-28I](https://github.com/KaririCode-PHP/examples/blob/9fb03265a75c7a73cf6811682a6359e2c9108646/results/kc28i/README.md)
reported +8.70% mixed and +13.81% quote throughput at 64 clients against
the previous HTTP implementation. Preserve both as regression workloads.
Those measurements exclude the durable path below. KC-27 agent tasks
measure installation and editing. F-01 human and agent usability remain open.

## Findings that change the design

### 1. A portable calculation can still have an HTTP-dependent application

Framework ADR-016 gives FlowEdge decode and encode closures and a PSR-15
FlowHandler. The framework requires PSR HTTP interfaces and leaves concrete
protocol packages optional. Its Flow can be reused without routing on protocol.
In examples/transports, QuoteRules validates quantity and prices the SKU.
However quote.php and starter/runtime/Access.php use an HTTP Response
inside shared dispatch, translate status back to a category and round-trip
successful JSON. OrderDelivery::create uses quantidade, calculates 1250 times
quantity again and returns an HTTP response. The two examples prove different
properties. A change to only one price rule can leave both local suites green
if their separate expectations change independently.

**Design test.** Change the price in one catalog fixture. Quote and create
must agree for the same authorized input and catalog revision. If the price
changes before commit, explicitly reprice or refuse a stale quote. Replaying
an existing receipt retains its original price. Map field aliases once at
ingress and reject ambiguous duplicates. Keep authorization specific to each
operation. A buyer allowed to quote need not be allowed to create.

### 2. Persistence needs named guarantees

| Existing path | Boundary to preserve | Failure to expose |
| --- | --- | --- |
| database/src/Connection/ReadWriteConnection.php | Request-local routing, primary after write with sticky reads | Stale replica presented as absence |
| query/src/Database/Connection.php | Own PDO statements and transaction API | A second connection escapes rollback |
| orm/src/Contract/DatabaseConnection.php and src/Outbox/OutboxWriter.php | Session, flush and dialect-specific insert | Outbox on another transaction or missing uniqueness |
| nosql/src/Contract/KeyValue and cache/src/Adapter | Redis commands, TTL and replaceable caches | Expired key mistaken for durable evidence |
| examples/starter/postgres/OrderDelivery.php | Transaction-local tenant, receipt, order and outbox | Re-execution after a lost response |

These interfaces do not establish a shared transaction by name. Keep a
small application-owned read port returning found, absent or unavailable,
and a separate atomic write operation accepting an authorized command.
Require evidence of the same transaction and tenant on every participating
statement. Forbid silent fallback to memory. A key-value projection can
support reads with explicit freshness and revision. A write adapter lacking
atomic receipt, order and outbox must fail composition for this profile.
Compare direct PDO with a native database adapter first. Add ORM only after
a rollback test spanning flush and outbox. Do not force one generic CRUD API.

### 3. Failure ownership spans boundaries

queue/src/Middleware/DeduplicationMiddleware.php tracks in-flight and
completed keys in instance memory. The example uses durable uniqueness.
service-client/src/Interceptor/RetryInterceptor.php applies its own retry
rules and can block during backoff. RemoteDispatch.php reserves attempts
and uses a local 800 ms budget after claiming work. Its sending row can
outlive a crash. Duplicate claim alone cannot prove receiver completion.

Give each effect one retry owner. Three queue deliveries each making three
client attempts can issue nine calls. Account for every physical attempt
against a durable delivery budget. Use monotonic remaining time locally.
Propagate a bounded remaining duration across machines. Begin a separate
delivery deadline after commit. An unsafe request with an unknown outcome
requires reconciliation by stable event ID. Retry only with established
receiver semantics. Persist attempt reservation before I/O. Never hold the
order transaction while waiting on a remote service.

### 4. Telemetry and evidence have different failure policies

[observer.php](observer.php) shows that FlowEdge calls observe before encode.
A throwing observer prevents encoding both accepted and rejected results.
A decode exception never reaches this observer. FlowHandler also invokes
the observer before encoding. A flow metric alone cannot count all requests.

Measure terminal outcomes at the outer edge, stages inside the flow and
delivery attempts at the receiver boundary. Keep optional export bounded
with a drop counter and no recursive reporting. Persist mandatory audit
evidence in the business transaction where required. Failure to persist it
aborts the write. An export failure after commit cannot undo the receipt.
Use observability's W3CTraceContext, FiberContextStorage and OTLP or Prometheus
exporters as integration candidates. Link retries by operation and event
within authorized trace storage. Allow only bounded operation, channel,
outcome and phase labels. Exclude raw bodies, credentials, tenant IDs,
idempotency keys and exception text. Test rejected and malformed requests too.

### 5. State integrity, adaptation and lifecycle are distinct

[retention.php](retention.php) mutates an object after a transition.
The recomputed current digest differs in both modes. Full retention detects
the altered snapshot. Disabled retention has no transitions to check and
hasIntactHistory returns true. That predicate alone cannot authorize a write.
Use immutable values through the entire object graph and verify a canonical
command fingerprint at the write boundary. PHP serialization hashes and
cross-language business identity serve different purposes.

Framework AdaptiveControl applies SkipStage to the next flow. A named stage
can be known without being safe to omit. Validate permitted transitions
before boot. A candidate skip must preserve the next input type, authorization,
validation, tenant binding, integrity and audit. Bind the next plan to the
declared scope. Reject global promotion of a tenant-specific adaptation.
Start with alerts only. Compare shadow decisions before enabling changes.
Require minimum samples, hysteresis, cooldown, versioning and rollback before
automating breaker, cache or worker changes.

runtime/src/Sandbox/RequestSandbox.php attempts all restorations before
raising on failure. tenancy/src/Bridge covers runtime, database, ORM, cache
and logging. Verify composition under interleaved fibers, cancellation and
stream closure. Retire a worker on failed cleanup. An immutable builder may
still capture request state. Reuse only proven stateless services.

## Capability map beyond one request

| Family | Existing components | Next proof |
| --- | --- | --- |
| Entry and exit | router, http, console, grpc, graphql, service-client | Same decision through native errors, deadlines and cancellation |
| Sessions and streams | websocket, sse, eventloop, async, async-primitives | Reauthorize messages, bound slow consumers, resume from acknowledged cursor |
| Durable work | queue, event-dispatcher, dataflow, processor-pipeline | Distinguish local notification, durable delivery and checkpoint. Crash between effect and ack |
| Identity and isolation | authenticator, authorization, tenancy, ratelimiter | Revoke access between attempts and during a session. Deny before lookup |
| Data representation | sanitizer, normalizer, validator, transformer, mapper, serializer, property-inspector | One typed conversion, preserve secrets and distinguish missing from null |
| Diagnostics | exception, error-handling, logging, observability, circuit-breaker | One terminal classification, correlated attempts, exporter loss and recovery |
| Composition | dependency-injection, container, configurator, dotenv, class-discovery, autoload | Verify scoped cleanup and parity of dynamic and compiled boot |
| Presentation | template, i18n, parser | Localize at the edge, escape by output context, bound parsing work |
| Adoption | cli, devkit, documentation, examples, specification | Generate one operation, regenerate without overwriting, check named arguments and locked versions |

Use distinct interaction shapes. A unary exchange ends with one answer.
SSE needs cursor ownership and a replay gap policy. WebSocket needs session
identity, message authorization and bounded outbound buffering. A queue
consumer acknowledges after a durable effect. A batch checkpoint advances
only with committed outputs. The existing optional examples exercise
different subsets. An in-memory event store cannot promise restart replay.
An asynchronous return type cannot establish nonblocking database or
filesystem access. Measure loop lag while another request makes progress.

## Proposed experiment before any new DSL

Use the existing framework, contracts and adapters. Put experimental
types in the example application. Keep a direct PHP implementation as
the control. No global context, automatic discovery or new kernel API.

1. Decode into a versioned command. Establish trusted actor and tenant
   independently of payload. Bound input size and authenticate before
   protected lookups. Check action and resource policy before exposing data.
2. Prepare immutable values. Read a versioned catalog and run the common
   pricing function. Reject accumulated errors before any durable effect.
3. Within one transaction reserve by tenant, actor, operation version and
   opaque key. Compare the canonical fingerprint. Reauthorize each replay.
   Same fingerprint returns the stored business projection. Different input
   conflicts. Recheck mutable preconditions on first execution.
4. Commit order, receipt, outbox and required audit together. Project the
   result through the requested channel. Never replay serialized HTTP bytes
   into another protocol. A lost connection after commit leaves work intact.
5. Deliver independently. Preserve event identity across redelivery.
   Distinguish pending, confirmed, uncertain and terminal failure. Reconcile
   against receiver evidence before releasing uncertain work.

### Acceptance scenarios

| Injection | Required observation |
| --- | --- |
| Concurrent HTTP and CLI create with one key, then gRPC replay | One order, one receipt, one event, equivalent native answers |
| Different payload under the same key | Conflict, unchanged receipt, zero additional events |
| Same key in another tenant, revoked actor, unknown SKU | Tenant separation, denied replay, no existence leak |
| Lagging replica, cache outage or database outage | Fresh read or declared unavailability. No false absence |
| Abort after flush before commit | Zero durable rows across all four records |
| Disconnect after commit before encoding | Replay recovers the original projection without repeating pricing effects |
| Receiver commits and ack disappears | One durable receiver effect or explicit uncertain outcome |
| Exporter blocked, audit write fails | Optional loss visible, mandatory failure rolls back |
| Two interleaved tenants, cancellation and failed restore | No leaked context, no reusable contaminated worker |
| Replay gap, slow stream, revoked session | Explicit resync, bounded memory, no further protected delivery |
| Poison batch row and crash during checkpoint | Stable per-row decision, no duplicate committed effects |
| Adaptation tries to skip a mandatory stage | Rejected before serving, prior plan remains valid |

Start with HTTP and CLI on PostgreSQL. Then substitute a second persistence
adapter and add unary gRPC and GraphQL. Finally connect a real broker and
a controlled receiver, and exercise streams separately. Publish failures
as well as successful runs. Compare direct and fluent implementations with
equal durability, instrumentation and retention under F-01 H12. Report
time to response and time to confirmed effect separately. Include worker
RSS, loop lag, queue age, pool wait and telemetry drops.

Only after these tests should the team infer which expressions deserve
public names. Ask humans and agents to change a pricing rule, add a channel
and diagnose an uncertain delivery. Measure incorrect effects and missing
policy checks before rewarding shorter code. Keep one-off policy in the
application until a second independent domain demonstrates reuse.
