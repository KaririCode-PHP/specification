# RFC F-01 · Fluent composition for ARFA Core

**Candidate 0.1, experimental.** Applies to opt-in PHP 8.4+ composition APIs.
The [specification candidate](../../spec/00-README.md) is at 4.6.2 and
[ARFA](../../arfa/ARFA-1.3-SPECIFICATION.md) at 1.3. This proposal reserves
no public symbols. Its MUST, SHOULD and MAY clauses follow BCP 14 within
this experiment only. A failure blocks promotion of the affected profile.

- [ARFA developer experience](../../adr/ADR-012-arfa-developer-experience.md) and [competitive performance criteria](experience/README.md)
- [PHP-first tooling and migration order](php-first.md)
- [FL-01 and FL-02 · Reading a result and removing a module](design/README.md)
- [FL-03 · Properties, types and semantic contracts](properties/README.md)
- [FL-04 · Preparing an operation from its signature](signatures/README.md)
- [FL-05 · An inspectable ARFA operation](semantic/README.md)
- [FL-06 · Compiling one ARFA operation](compiled/README.md)
- [FL-07 · Composing a quote across modules](modular/README.md)
- [FL-08 · Compiling module dependencies](compiler/README.md)
- [FL-09 · Discovering and compiling modules in PHP](native/README.md)
- [FL-10 · Declaring a quote in PHP](declarative/README.md)
- [FL-11 · Three executable domain studies](https://github.com/KaririCode-PHP/examples/tree/cf755d20280e813f97f7f0379c4dbbd2da21a07e/field-guide)
- [FL-12 · Checkout across memory, SQLite and PostgreSQL](equivalence/README.md)
- [FL-12B · Streaming, authorization and recovery](equivalence/extended.md)
- [FL-13 · One checkout over five channels](protocols/README.md)
- [FL-14 · Bounded recovery and delivery settlement](resilience/README.md)
- [FL-12 through FL-19 · Admission sequence](roadmap.md)
- [Decisions on ownership](../../adr/ADR-003-composition-boundaries.md),
  [type safety](../../adr/ADR-004-typed-composition.md) and
  [execution cost](../../adr/ADR-005-fluency-evidence.md)
- [Ecosystem review before expanding the experiment](review/README.md)
- [F-02 operation boundaries and executable transaction experiment](operation/README.md)
- [F-03 protocol independence and interaction models](interaction/README.md)
- [F-04 data access and adapter substitution](persistence/README.md)
- [Measured results and falsifiers](evidence.md)
- [Human and agent evaluation](study.md)
- [Runnable examples](lab/examples.php) and [contract tests](lab/verify.php)

## The user-facing decision

A reader should see the business steps in execution order. An editor should
offer only legal continuations. The application names its retention policy.
The following expression is the typed candidate in the lab. The input
preparation and three named methods are defined in [fixture.php](lab/fixture.php).
QuantityText declares trimming and validation. PrepareQuantity converts
validated digits to an integer. Pricing owns the three stage methods.
The four closures in [examples.php](lab/examples.php) isolate construction
for measurement. The rejection and capture probes deliberately use closures.

```php
$quote = $prepared
    ->first('price', $priceFn)
    ->then('discount', $discountFn)
    ->then('total', $totalFn)
    ->build($retention);

$result = $quote->run('8');
```

The result contains 9,500 cents. Input '0' produces a field rejection with
no run. A consumer must inspect the outcome before using the result.
The direct constructor remains the reference and the escape hatch for
custom state steps, wrapped preparation results and recovery policies.

## F1. Scope and dependencies

1. A component MUST remain installable with its documented dependencies.
   Domain code MUST NOT import a transport, service locator, global facade
   or the lab. Only the application composition root binds concrete services.
2. A component MAY expose an expression only when it removes a recurring
   decision or makes an invalid use detectable. A policy-free alias for a
   constructor does not qualify. Reuse outside the component requires two
   distinct working consumers and a comparison with native PHP.
3. A proposal MUST inventory existing verbs, overloads, named parameters,
   exceptions, side effects and boundaries. Existing meanings take precedence.
   A new shared runtime dependency requires a separate architectural decision.
4. Public methods MUST have real declarations and native return types.
   Refine relations using PHPDoc generics where native PHP erases information.
   Reject magic dispatch, executable string expressions, implicit container
   lookups, untyped configuration bags and hidden discovery on the run path.
   Payload fields, correlation metadata and stage IDs are data, never code.

## F2. State machine and type rules

Let P(T) be prepared input producing T, S(T) a nonempty sequence ending
in T, and F an existing executable Flow. A is an accepted input supertype
of T. A processor receives one argument. Its return type U becomes the
new current type. A source transforms sanitized data only after validation.

| Receiver | Expression | Result | Earliest rejection |
| --- | --- | --- | --- |
| P(T) | first(id, Closure(A) to U) | S(U) | Analyzer for incompatible input |
| S(T) | then(id, Closure(A) to U) | S(U) | Analyzer for incompatible input |
| S(T) | build(retention) | F | Construction for invalid policy, name or duplicate |
| F | run(raw, metadata) | FlowResult | Preparation, then stage execution |
| F | runAsync(raw, promises, metadata) | Promise of FlowResult | Promise settles using the same outcome rules |

- F2.1. The typed grammar is exactly `first then* build`. The caller MUST
  supply a retention policy. Build is terminal for its result. Building
  a second branch MUST leave the first and the common prefix unchanged.
  Stage order is source order. A plan MUST NOT run business callbacks.
- F2.2. For each edge, the prior output type MUST be assignable to the
  next input, including nullability. An unproven mixed boundary MUST be
  reported as unchecked. PHPDoc is a static guarantee conditional on
  truthful declarations and analysis of the consumer. Dynamic dispatch
  and unchecked casts cannot establish this profile.
- F2.3. Stage names MUST satisfy the existing Stage contract, 1–64 ASCII
  characters matching `[a-z0-9][a-z0-9._-]{0,63}` over the whole name.
  Reject duplicates before execution. Never silently rename, reorder,
  replace or omit a stage. The baseline permits empty pipelines. Only the
  new nonempty composition syntax has the first-stage requirement.
- F2.4. P(T) in this lab is restricted to direct values. Wrapped
  SanitizationResult and TransformationResult need explicit unwrapping
  types before admission. The typed proof ends at build. The current
  FlowResult does not guarantee a statically typed final payload.
- F2.5. The typed profile excludes asynchronous callbacks, custom error
  strategies and adaptive stage removal. Running synchronous steps via
  promises does not make I/O nonblocking. An adaptive extension MUST prove
  type compatibility of every reachable path after a skip and MUST never
  skip mandatory authorization, integrity or effect barriers.

## F3. Semantics and failures

The observable reference is the explicit Preparation, StatePipeline and
Flow with matching stages, retention, clock and policy. For equal input,
configuration and external outcomes, adapters MUST preserve the following.

| ARFA property | Required observation | Failure condition |
| --- | --- | --- |
| P1, I1–I4 | Data, version, metadata, digest and retained transitions | Mutation, stale data, altered retention or weaker hash |
| P2 | Preparation order, stage sequence, error identity and result | Extra execution, changed order or silent recovery |
| P3 | Actions affect only the returned next flow | Mutation of the current or unrelated flow |
| P4 | Same accepted value or domain rejection across adapters | Business branching on protocol |
| P5 | Stage identities, outcomes, metric keys and observation count | Missing, duplicated or payload-bearing telemetry |

1. Decode at the edge. Sanitize, validate, transform and construct in that
   order. Reject invalid data before creating state or executing a stage.
   Create state version 1. Each data transition increments the version once.
   Preserve the framework's SHA-256 over serialized data and its explicit
   retention choice. Use a deterministic clock for timestamp comparisons.
2. Reject malformed declarations at analysis or build. Reject invalid input
   with structured field errors. Propagate execution failures with the
   original cause through the existing fail-fast path. A PHP type error is
   a programming defect. Never render it as a successful business result.
   A handled failure or accumulated errors MUST NOT authorize a write.
3. The adapter owns decode, encode and transport error mapping. For the lab,
   HTTP 200 and 422 correspond to an amount and a range rejection. The argv
   adapter returns the same amount or error code. It is an in-process edge.
4. A worker MAY reuse only verified request-independent plans. Identity,
   tenant, transactions and mutable caches belong to the request scope.
   A readonly property can point to mutable state. Reject unreviewed
   captures for worker reuse. Revalidate after a dependency or policy change.
5. Observe once at the owning boundary. Export bounded stage identifiers,
   status and duration. Do not export bodies, tokens or raw tenant IDs.
   Preserve ordering, shape and valid durations. Wall time, generated IDs
   and timestamps need not be numerically equal across separate runs.

## F4. Cost and failure containment

For n stages the candidate MUST append in O(1) per declaration, lower
iteratively in expected O(n) time and O(n) memory, and execute through
the original Flow. Include the cost of name validation. Serialization
and hashing still depend on payload size. Reject recursive traversal,
prefix copying on every append and any request-time builder or reflection
introduced by this syntax. Explicit construction remains available.
Dynamic builds need their own qualification before use in a request loop.

## F5. Admission

Record the exact PHP and analyzer versions, dependency lock, compiler
settings, executor, fixtures, raw observations and exclusions. A successful
local test qualifies only that fixture. Missing evidence stays open.
A semantic, privacy or isolation failure overrides any speed or token win.
The profile requires both the [technical checks](evidence.md) and
[independent evaluation](study.md). Compatibility includes public named
arguments, direct construction, existing errors and off-ramp tests.

A standards amendment requires maintainer review, the repository's change
process and a new minor specification version for new normative rules.
An ARFA principle change requires its own architecture decision.
No promotion to Reactive or Full follows from this experiment.
