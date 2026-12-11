# ARFA Technical Specification

## Adaptive Reactive Flow Architecture

### Version 1.3 — Final Release

---

## Document Information

| Field | Value |
|-------|-------|
| Specification | ARFA — Adaptive Reactive Flow Architecture |
| Version | 1.3 |
| Status | Final Release |
| Date | February 2026 |
| Supersedes | Version 1.2 (November 2025) |
| Editors | Walmir Silva (KaririCode Framework) |
| Type | Architectural Pattern Specification |
| License | Creative Commons Attribution 4.0 International |
| Patent Status | Patent Pending |

---

## Revision History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | November 2025 | Initial specification |
| 1.1 | November 2025 | Errata: History policies, revert terminology |
| 1.2 | November 2025 | DPO integration, REST API guide, resilience patterns |
| 1.3 | February 2026 | Conformance levels, corrected complexity claims, runtime requirements, removed unsubstantiated claims |

### Changes in Version 1.3

Version 1.3 corrects architectural claims against verified runtime capabilities of PHP 8.4 and comparable platforms. Specific changes:

1. **Conformance Levels**: Introduced three conformance tiers (Core, Reactive, Full) replacing the implicit assumption of uniform async capability.
2. **Structural Sharing**: Corrected claims to reflect copy-on-write semantics native to target runtimes rather than userland persistent data structures.
3. **History Policy**: Resolved contradiction between "complete history" patent claims and compression. History completeness is now defined relative to the configured retention policy.
4. **Adaptive Control**: Replaced "ML-based optimization" with "metric-driven heuristic control" reflecting actual implementation.
5. **Runtime Requirements**: Documented that Reactive and Full conformance levels require a non-blocking I/O runtime.
6. **Performance Bounds**: Replaced absolute throughput numbers with methodology-relative bounds.

---

## Abstract

This specification defines the **Adaptive Reactive Flow Architecture (ARFA)**, an architectural pattern for building auditable, resilient data processing systems. ARFA integrates immutable state management, composable processing pipelines, metric-driven adaptive control, and a novel Data Preparation Object (DPO) pattern for declarative input validation.

The architecture addresses three fundamental challenges:

1. **Concurrency Safety**: Elimination of shared mutable state through immutable state transformations.
2. **System Resilience**: Integration of circuit breakers, rate limiters, and heuristic-driven reconfiguration.
3. **Input Integrity**: Declarative data preparation with fail-fast semantics at system boundaries.

This specification provides formal definitions, algorithms, complexity analysis, and conformance requirements. The architecture is defined independently of any specific programming language, with reference implementation in PHP 8.4+ (KaririCode Framework).

**Target Audience**: System architects, framework implementers, technical reviewers.

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Notation and Terminology](#2-notation-and-terminology)
3. [Core Architecture](#3-core-architecture)
4. [Formal Specification](#4-formal-specification)
5. [Data Preparation Object (DPO) Pattern](#5-data-preparation-object-dpo-pattern)
6. [Conformance Levels](#6-conformance-levels)
7. [Protocol Abstraction Layer](#7-protocol-abstraction-layer)
8. [Resilience and Fault Tolerance](#8-resilience-and-fault-tolerance)
9. [Adaptive Control System](#9-adaptive-control-system)
10. [Observability](#10-observability)
11. [Performance Characteristics](#11-performance-characteristics)
12. [Security Considerations](#12-security-considerations)
13. [Implementation Requirements](#13-implementation-requirements)
14. [References](#14-references)
15. [Appendices](#15-appendices)

---

## 1. Introduction

### 1.1 Purpose

This specification defines the ARFA architectural pattern with sufficient precision for independent implementation. Conforming implementations MUST provide semantically equivalent behavior for a given conformance level (§6) regardless of host language.

### 1.2 Scope

ARFA defines:

- A state management model based on immutable transformations.
- A composable pipeline execution model with configurable concurrency.
- A metric-driven adaptive control loop for runtime reconfiguration.
- A protocol abstraction layer decoupling business logic from transport.
- A data preparation pattern for boundary validation.

ARFA does not define:

- Specific wire protocols or serialization formats.
- Database access patterns or ORM behavior.
- User interface rendering or templating.
- Deployment topology or container orchestration.

### 1.3 Design Goals

1. **Correctness over performance**: Type safety and immutability take precedence over raw throughput. Measured overhead for immutability MUST NOT exceed 20% relative to mutable equivalents in equivalent benchmarks.
2. **Explicit over implicit**: All state transitions are auditable. No hidden mutation.
3. **Composable over monolithic**: Every processing unit is independently testable and replaceable.
4. **Resilient over optimistic**: The system assumes failure and degrades gracefully.
5. **Observable over opaque**: Every operation produces traceable metrics.

### 1.4 Relationship to Prior Work

ARFA draws from established patterns and acknowledges their influence:

- **Event Sourcing** (Fowler, 2005): ARFA's state history is inspired by event sourcing but stores state snapshots rather than event deltas. This is a deliberate trade-off: O(1) state retrieval at any version versus O(k) event replay, at the cost of higher storage (§4.2.4).
- **Reactive Streams** (Reactive Streams Initiative, 2014): ARFA's flow composition uses similar principles but does not require backpressure semantics at the specification level.
- **Circuit Breaker** (Nygard, 2007): Adopted directly for resilience patterns (§8).
- **Persistent Data Structures** (Okasaki, 1999): Referenced for structural sharing theory. Implementations MAY use language-native copy-on-write semantics rather than userland persistent structures (§4.2.3).
- **Pipeline Pattern** (Hohpe & Woolf, 2003): The ProcessorPipeline extends the Pipes and Filters pattern with adaptive reconfiguration.

### 1.5 Notation Conventions

The key words "MUST", "MUST NOT", "REQUIRED", "SHALL", "SHOULD", "SHOULD NOT", "RECOMMENDED", "MAY", and "OPTIONAL" are interpreted as described in RFC 2119.

---

## 2. Notation and Terminology

### 2.1 Formal Notation

This specification uses standard mathematical notation:

- `∀` — universal quantifier ("for all")
- `∃` — existential quantifier ("there exists")
- `∈` — set membership
- `→` — function mapping or state transition
- `∘` — pipeline composition (pipe operator): `(f ∘ g)(x) = g(f(x))`, i.e., left-to-right application. This differs from standard mathematical function composition where `(f ∘ g)(x) = f(g(x))`.
- `⟹` — logical implication
- `□` — end of proof
- `≡` — definitional equivalence

### 2.2 Type Notation

Types are expressed in a Haskell-like notation for precision. Implementations MUST preserve the semantic intent; syntactic correspondence is not required.

```
T → U              -- Function from T to U
Maybe T             -- Optional value (T or Nothing)
[T]                 -- Ordered collection of T
Map K V             -- Key-value mapping
(T, U)              -- Product type (tuple)
T | U               -- Sum type (union)
```

### 2.3 Glossary

**Adaptation**: Runtime reconfiguration triggered by metric thresholds. Not machine learning; heuristic control with configurable rules.

**Circuit Breaker**: Resilience pattern preventing cascading failures through fail-fast state transitions.

**Conformance Level**: One of three implementation tiers (Core, Reactive, Full) defining required capabilities.

**Copy-on-Write (CoW)**: Memory optimization where data is shared until mutation, at which point a copy is created. Many language runtimes (PHP, Swift, Rust's Rc) provide this natively for value types.

**Data Preparation Object (DPO)**: Active data structure combining input validation, sanitization, and transformation with fail-fast semantics.

**Fiber**: Cooperative multitasking primitive (PHP 8.1+). Allows pause/resume of execution stacks without OS threads.

**Immutable State**: Object whose fields cannot be modified after construction. Transformations produce new instances.

**Non-blocking Runtime**: Execution environment providing an event loop and non-blocking I/O primitives. Examples: Revolt (PHP), Swoole (PHP), Tokio (Rust), Netty (Java).

**PayloadState**: Immutable container holding processed data, metadata, accumulated errors, and configurable transformation history.

**Processor**: Unit of computation transforming a PayloadState into a new PayloadState.

**ProcessorPipeline**: Ordered composition of Processors with resilience integration.

**ReactiveFlow**: Pipeline execution model. At Core conformance, executes synchronously. At Reactive conformance, supports concurrent execution via Futures/Promises.

---

## 3. Core Architecture

### 3.1 Architectural Overview

ARFA defines six components arranged in a strict layering:

```
┌─────────────────────────────────────────────────────┐
│  Protocol Abstraction Layer                         │
│  (HTTP, gRPC, GraphQL, WebSocket, SSE, CLI)         │
└────────────────────────┬────────────────────────────┘
                         │ decode / encode
┌────────────────────────▼────────────────────────────┐
│  Data Preparation Object (DPO)                      │
│  Sanitize → Validate → Transform                    │
└────────────────────────┬────────────────────────────┘
                         │ prepared data or errors
┌────────────────────────▼────────────────────────────┐
│  PayloadState (Immutable)                           │
│  data + metadata + errors + history + version       │
└────────────────────────┬────────────────────────────┘
                         │ transform
┌────────────────────────▼────────────────────────────┐
│  ProcessorPipeline / ReactiveFlow                   │
│  Composed processors with resilience                │
└────────────────────────┬────────────────────────────┘
                         │ metrics
┌────────────────────────▼────────────────────────────┐
│  Adaptive Control                                   │
│  Metrics → Thresholds → Reconfiguration             │
└─────────────────────────────────────────────────────┘
```

### 3.2 Governing Principles

**Principle 1: Immutable State Transformation**

```
∀s ∈ States, ∀t ∈ Transformations:
  t(s) = s' where s ≠ s' ∧ immutable(s) ∧ immutable(s')
```

Every transformation produces a new state. The original state is never modified. Concurrent reads to any state are safe without synchronization.

**Principle 2: Reactive Flow Composition**

```
Pipeline = p₁ ∘ p₂ ∘ ... ∘ pₙ
where pᵢ: PayloadState → PayloadState              (Core)
  or  pᵢ: PayloadState → Future<PayloadState>      (Reactive)
```

Processors compose sequentially. At Core conformance, composition is synchronous. At Reactive conformance, composition MAY be asynchronous via Futures or equivalent.

**Associativity**: `(p₁ ∘ p₂) ∘ p₃ ≡ p₁ ∘ (p₂ ∘ p₃)` — pipeline composition is associative.

**Principle 3: Metric-Driven Adaptive Control**

```
Control(t) = {metrics(t), thresholds, rules} → Reconfiguration(t+1)
```

The system collects runtime metrics (latencies, error rates, throughput) and applies configurable threshold rules to trigger reconfiguration. This is a heuristic control loop, not a learning system. The rules are explicit and auditable.

**Principle 4: Protocol Independence**

```
∀protocol ∈ {HTTP, gRPC, GraphQL, WebSocket, SSE, CLI}:
  ARFA(data, protocol) → Result
  where business logic is independent of protocol
```

Business logic operates on abstract Request/Response types. Protocol-specific adapters handle encoding, decoding, and transport concerns.

**Principle 5: Continuous Observability**

```
∀operation ∈ System:
  ∃trace(operation) ∧ ∃metrics(operation) ∧ ∃log(operation)
```

Every operation is traceable, measurable, and loggable. Observability is not optional; it is structural.

### 3.3 Data Flow

The canonical execution sequence:

```
1.  Protocol.decode(input) → RawData
2.  DPO.fromRaw(RawData) → DPO<T>
3.  DPO.process(pipeline) → PreparedData | Errors
4.  IF DPO.isValid() THEN
5.    PayloadState.create(PreparedData) → PayloadState₀
6.    Pipeline.execute(PayloadState₀) → PayloadStateₙ
7.    AdaptiveControl.record(Pipeline.metrics())
8.    IF AdaptiveControl.shouldReconfigure() THEN
9.      AdaptiveControl.apply(reconfiguration)
10.   END IF
11.   Protocol.encode(PayloadStateₙ) → Output
12. ELSE
13.   Protocol.encodeErrors(DPO.getErrors()) → ErrorOutput
14. END IF
```

### 3.4 Layering Constraints

**Constraint 3.4.1 (Acyclicity)**

```
∀L₁, L₂ ∈ Layers: L₁.dependsOn(L₂) ⟹ ¬L₂.dependsOn(L₁)
```

No circular dependencies between layers.

**Constraint 3.4.2 (Unidirectional Data Flow)**

```
Data flows:     Protocol → DPO → PayloadState → Pipeline → Protocol
Feedback flows: Metrics → AdaptiveControl → Pipeline (reconfiguration only)
```

Feedback never mutates in-flight state. Reconfiguration applies to subsequent executions.

**Constraint 3.4.3 (Separation of Concerns)**

| Component | Responsibility | Does NOT |
|-----------|---------------|----------|
| DPO | Input validation, sanitization, transformation | Execute business logic |
| PayloadState | Immutable state container with history | Validate or transform data |
| Pipeline | Business logic composition with resilience | Handle protocol encoding |
| AdaptiveControl | Metric collection and threshold evaluation | Modify in-flight state |
| Protocol | Transport encoding/decoding | Contain business rules |

### 3.5 DPO Integration Point

**Design Decision**: DPO processes data **before** it enters PayloadState.

**Rationale**:

1. **Fail-fast**: Invalid data is rejected before expensive processing.
2. **Separation**: Data preparation is distinct from business logic.
3. **Auditability**: DPO validation results + PayloadState history provide complete audit trail.
4. **Efficiency**: Validation executes once at the boundary, not in every processor.

**Rejected Alternative**: Performing validation inside ProcessorPipeline would violate single responsibility, allow invalid data into immutable state, and require redundant validation in every processor.

---

## 4. Formal Specification

### 4.1 Axioms

**Axiom 4.1.1 (Immutable State Transformation)**

```
∀s ∈ States, ∀t ∈ Transformations:
  t(s) = s' where s ≠ s' ∧ immutable(s) ∧ immutable(s')
```

Transformations are pure functions from state to state. No side effects on the input state.

**Proof obligation**: Implementations MUST verify immutability via one or more of: language-level `readonly`/`final` modifiers, runtime freeze semantics, or property-level write protection.

**Axiom 4.1.2 (Reactive Flow Composition)**

```
Pipeline<T> = p₁ ∘ p₂ ∘ ... ∘ pₙ
where pᵢ: State<T> → State<T>          (Core)
  or  pᵢ: State<T> → Future<State<T>>  (Reactive)
```

**Associativity Property**:

```
∀f, g, h ∈ Processors: (f ∘ g) ∘ h ≡ f ∘ (g ∘ h)
```

**Proof**: Pipeline composition is sequential left-to-right application. This specification defines `∘` as the **pipe operator** (not mathematical function composition): `(f ∘ g)(x) = g(f(x))`, meaning `f` executes first, then `g` receives `f`'s output. For Core conformance, this is trivially associative: `((f ∘ g) ∘ h)(x) = h(g(f(x))) = (f ∘ (g ∘ h))(x)`. For Reactive conformance: Future/Promise `flatMap` (or `then`) satisfies associativity when the implementation correctly propagates values and errors. Implementations MUST verify this property via integration tests. □

**Axiom 4.1.3 (Error Accumulation)**

```
∀e ∈ Errors, ∀s ∈ States:
  addError(s, e) = s' where s'.errors = s.errors ++ [e]
                         ∧ s'.data = s.data
```

Errors accumulate without discarding prior state. Processing MAY continue after non-fatal errors (Railway-Oriented Programming).

**Note**: `addError` produces a new PayloadState instance with the same `version`, `hash`, and `data` as the source. This is intentional: error accumulation is metadata enrichment, not a state transformation. Two instances with the same version are permitted if and only if they differ solely in their `errors` list. The `version` field tracks data transformations, not instance identity.

### 4.2 PayloadState

#### 4.2.1 Type Definition

```
data PayloadState<T> = PayloadState {
  data            :: T,                     -- Immutable payload
  metadata        :: Map String Any,        -- Protocol context, correlation IDs
  errors          :: [ProcessingError],     -- Accumulated errors
  history         :: [StateTransition],     -- Transformation log
  retentionPolicy :: RetentionPolicy,       -- History retention strategy
  version         :: Nat,                   -- Monotonic version counter
  timestamp       :: Time,                  -- Creation time (nanosecond precision)
  hash            :: Hash                   -- SHA-256 integrity hash
}

data RetentionPolicy =
    Full                                    -- Retain all transitions
  | Bounded Int                             -- Retain last N transitions
  | Sampled (TransitionMeta → Bool)         -- Retain matching transitions
  | Disabled                                -- No history (version still increments)

-- TransitionMeta contains only fields available at decision time:
data TransitionMeta = TransitionMeta {
  version   :: Nat,                         -- Target version number
  timestamp :: Time,                        -- Transition creation time
  isRevert  :: Bool                         -- Whether this is a reversion
}
-- Note: hash values are NOT available in the predicate because the
-- predicate executes during retain(), after transform computes the
-- transition but before the new PayloadState is fully constructed.
-- Predicates operate on structural metadata, not content hashes.

data StateTransition<T> = StateTransition {
  timestamp   :: Time,                      -- When the transformation occurred
  inputHash   :: Hash,                      -- SHA-256 of source state data
  outputHash  :: Hash,                      -- SHA-256 of resulting state data
  version     :: Nat,                       -- Version of the resulting state
  snapshot    :: T                          -- Complete state data at this version
}
-- The snapshot field stores the actual data, enabling O(1) retrieval for
-- revertToVersion. This is the fundamental trade-off vs. Event Sourcing:
-- O(s) storage per transition in exchange for O(1) state retrieval at any
-- retained version. Use Bounded or Disabled retention to control cost.

data ReversionTransition<T> = ReversionTransition {
  timestamp     :: Time,                    -- When the reversion occurred
  inputHash     :: Hash,                    -- Hash of state before reversion
  outputHash    :: Hash,                    -- Hash of reverted-to data
  version       :: Nat,                     -- Version of the resulting state
  snapshot      :: T,                       -- Data restored from target version
  targetVersion :: Nat                      -- Original version being reverted to
}
-- ReversionTransition extends StateTransition with targetVersion.
-- History list type: [StateTransition<T> | ReversionTransition<T>]
```

#### 4.2.2 Invariants

**Invariant I1 (Immutability)**

```
∀ps: PayloadState<T>, ∀f: Field, ∀v: Value:
  ps.f = v ⟹ ∀t' > t: ps.f = v
```

Once constructed, no field of a PayloadState instance changes. This is enforced by language mechanisms (`readonly class` in PHP 8.2+, `final` fields in Java, `Readonly` structs in C#).

**Invariant I2 (Version Monotonicity)**

```
∀ps₁, ps₂: PayloadState<T>:
  ps₂ = transform(ps₁, f) ⟹ ps₂.version = ps₁.version + 1
```

Versions strictly increase. They are never reused, even after revert operations.

**Invariant I3 (History Consistency)**

```
∀ps: PayloadState<T>:
  |ps.history| ≤ ps.version - 1
```

History length is bounded by the retention policy. With `Full` retention: `|ps.history| = ps.version - 1`. With other policies: `|ps.history| ≤ ps.version - 1`.

**Note on History Completeness**: Versions 1.0–1.2 of this specification used the term "complete history." Version 1.3 clarifies: history completeness is defined relative to the configured `RetentionPolicy`. The `Full` policy provides complete history. Other policies provide configurable-fidelity history. Implementations MUST document which policy is active and its implications for auditability.

**Invariant I4 (Hash Integrity)**

```
∀ps: PayloadState<T>:
  ps.hash = SHA256(serialize(ps.data))
```

The hash covers the data field only. Metadata and errors are not hashed. This enables content-addressable verification without metadata sensitivity.

#### 4.2.3 Operations

**Operation: transform**

```
transform :: PayloadState<T> → (T → T) → PayloadState<T>
transform ps f =
  let newData   = f(ps.data)
      newHash   = SHA256(serialize(newData))
      now       = now()
      transition = StateTransition {
        timestamp   = now,
        inputHash   = ps.hash,
        outputHash  = newHash,
        version     = ps.version + 1,
        snapshot    = newData
      }
      newHistory = retain(ps.retentionPolicy, ps.history ++ [transition])
  in PayloadState {
    data            = newData,
    metadata        = ps.metadata,         -- shared, not copied
    errors          = ps.errors,           -- shared, not copied
    history         = newHistory,
    retentionPolicy = ps.retentionPolicy,
    version         = ps.version + 1,
    timestamp       = now,
    hash            = newHash
  }
```

**Complexity**:

- Time: O(1) amortized for state creation. O(c) for retention policy application where c = cost of retention evaluation.
- Space: O(δ) where δ = size of changed fields. Unchanged fields (metadata, errors, retentionPolicy) are shared by reference. The runtime's native value semantics determine whether `data` is fully copied or shared via copy-on-write.

**Implementation Note on Memory Efficiency**: The specification does not mandate userland persistent data structures (e.g., HAMT, finger trees). Implementations SHOULD leverage the host language's native memory optimization:

- **PHP 8.4+**: Arrays use copy-on-write (CoW) via reference counting. When a PayloadState is created with `transform()`, unchanged array segments share memory until written. This provides structural sharing at the engine level without userland overhead.
- **Java/Kotlin**: Consider `java.util.Collections.unmodifiableMap()` or Vavr persistent collections.
- **Rust**: `Arc<T>` provides shared ownership with O(1) clone for unchanged data.

Implementations MUST NOT claim specific memory reduction percentages without published benchmarks using their specific runtime and data patterns.

**Operation: revertToVersion**

**Algorithm 7: State Version Revert**

```
function revertToVersion(ps, targetVersion):
  -- Search history for target version's snapshot
  for each transition in ps.history:
    if transition.version = targetVersion:
      now ← now()
      reversionEntry ← ReversionTransition {
        timestamp     = now,
        inputHash     = ps.hash,
        outputHash    = transition.outputHash,
        version       = ps.version + 1,
        snapshot      = transition.snapshot,
        targetVersion = targetVersion
      }
      newHistory ← retain(ps.retentionPolicy, ps.history ++ [reversionEntry])
      return Just(PayloadState {
        data            = transition.snapshot,   -- Direct retrieval: O(1)
        metadata        = ps.metadata,
        errors          = ps.errors,
        history         = newHistory,
        retentionPolicy = ps.retentionPolicy,
        version         = ps.version + 1,        -- Version INCREASES, never rewinds
        timestamp       = now,
        hash            = transition.outputHash
      })
  return Nothing                                 -- Target version not in retained history
```

**Semantic Clarification**: Revert creates a **new state** whose data matches a historical version. It does not mutate the current state (impossible under Axiom 4.1.1). The version counter always increases.

**Complexity**: O(h) for linear history search, where h = |history|. Once the target transition is found, data retrieval is O(1) via the `snapshot` field — no reconstruction needed. Implementations MAY use indexed history (e.g., version → offset map) for O(1) lookup at the cost of additional memory.

**Availability**: This operation requires `Full` or `Bounded` retention policy with sufficient depth. Under `Disabled` policy, `revertToVersion` MUST return Nothing.

#### 4.2.4 Trade-off Analysis: PayloadState vs. Event Sourcing

| Dimension | PayloadState (ARFA) | Event Sourcing |
|-----------|-------------------|----------------|
| Storage unit | State snapshot | Event (delta) |
| Current state retrieval | O(1) — direct access | O(k) — replay k events |
| Historical state retrieval | O(h) — search history | O(k) — replay to point |
| Storage cost per transition | O(s) per snapshot | O(δ) per event |
| Total storage | O(n × s) with Full retention | O(n × δ) |
| Audit trail | State at each version | Events that caused changes |
| Complexity | Lower — no projection needed | Higher — requires projections |

Where: n = number of transitions, s = average state size, δ = average event size, h = history length.

**When to use PayloadState**: Request-scoped processing where rapid state access matters more than storage efficiency. Typical web request pipelines with 5–20 transformations.

**When to use Event Sourcing**: Long-lived aggregates with thousands of events where storage efficiency and event replay semantics are required.

**Combined approach**: DPO validation history (events) + PayloadState pipeline history (snapshots) provides both patterns where appropriate. The specification does not mandate one over the other for persistence.

### 4.3 ProcessorPipeline

#### 4.3.1 Type Definition

```
data ProcessorPipeline<T> = ProcessorPipeline {
  processors    :: [Processor<T>],
  errorStrategy :: ErrorStrategy,
  middleware    :: [PipelineMiddleware<T>]
}

class Processor<T> where
  process :: PayloadState<T> → PayloadState<T>          -- Core conformance
  -- or --
  process :: PayloadState<T> → Future<PayloadState<T>>  -- Reactive conformance

data ErrorStrategy =
    FailFast        -- Stop on first error
  | Accumulate      -- Collect all errors, continue processing
  | Custom (ProcessingError → ErrorAction)

data ErrorAction = Continue | Halt | Skip
```

#### 4.3.2 Execution Algorithm

**Algorithm 1: Pipeline Execution (Core Conformance)**

```
function executePipeline(pipeline, initialState):
  currentState ← initialState
  for each processor in pipeline.processors:
    try:
      currentState ← processor.process(currentState)
      recordMetric("processor.duration", elapsed)
      recordMetric("processor.success", 1)
    catch error:
      recordMetric("processor.failure", 1)
      match pipeline.errorStrategy:
        FailFast    → throw PipelineError(currentState.addError(error))
        Accumulate  → currentState ← currentState.addError(error)
        Custom(fn)  → match fn(error):
                        Continue → currentState ← currentState.addError(error)
                        Halt     → throw PipelineError(currentState.addError(error))
                        Skip     → continue
  return currentState
```

**Note on FailFast Semantics**: Under FailFast, the pipeline throws a `PipelineError` carrying the state-with-error. This propagates control to the caller's error boundary (try/catch in the protocol layer), preserving fail-fast behavior while making the accumulated state available for diagnostics. Under Accumulate, the pipeline always returns a PayloadState — the caller MUST inspect `state.errors` to detect failures.

**Complexity**: O(n × p) where n = number of processors, p = average processor cost.

**Algorithm 2: Pipeline Execution (Reactive Conformance)**

```
function executePipelineAsync(pipeline, initialState):
  currentFuture ← Future.resolved(initialState)
  for each processor in pipeline.processors:
    currentFuture ← currentFuture.flatMap(state →
      processor.process(state)
        .map(newState →
          recordMetric("processor.duration", elapsed)
          recordMetric("processor.success", 1)
          return newState
        )
        .recover(error →
          recordMetric("processor.failure", 1)
          match pipeline.errorStrategy:
            FailFast   → Future.failed(error)
            Accumulate → Future.resolved(state.addError(error))
            Custom(fn) → ... (as above)
        )
    )
  return currentFuture
```

**Requirement**: Reactive conformance requires a non-blocking runtime providing a Future/Promise type that satisfies:

1. **Resolution**: A Future resolves to exactly one value or one error.
2. **Composition**: `flatMap` (or `then`) chains Futures sequentially.
3. **Error propagation**: Errors propagate through the chain unless recovered.

#### 4.3.3 Error Recovery

**Definition 4.3.1 (Error Handler Completeness)**

```
∀e ∈ Errors: ∃h ∈ ErrorHandlers ∪ {defaultHandler}:
  h(e, state) → RecoveredState | TerminalError
```

Every error is handled by exactly one handler. The handler set includes a default handler that catches all unmatched errors.

**Proof**: By construction. The error strategy defines handling for every error. The `FailFast` strategy handles all errors by throwing a `PipelineError` carrying the error-enriched state. The `Accumulate` strategy handles all errors by continuing with accumulated state. The `Custom` strategy delegates to a function that MUST return an `ErrorAction` for every input. The exhaustiveness of `ErrorAction` (three variants: Continue, Halt, Skip) ensures totality. □

### 4.4 Theorems

**Theorem 4.4.1 (Concurrent Read Safety)**

For any PayloadState `ps` and any number of concurrent readers `r₁, r₂, ..., rₙ`:

```
∀i, j ∈ [1..n]: rᵢ(ps.data) = rⱼ(ps.data)
```

All readers observe the same value. No synchronization is required.

**Proof**: By Invariant I1, `ps.data` is immutable after construction. Reads of immutable data are inherently thread-safe; the value cannot change between reads. This holds regardless of concurrency model (threads, fibers, coroutines, processes). □

**Theorem 4.4.2 (Pipeline Determinism)**

For a pipeline `P = p₁ ∘ p₂ ∘ ... ∘ pₙ` where each `pᵢ` is a pure function:

```
∀s: PayloadState<T>: P(s) = P(s)
```

Repeated execution with the same input produces the same output.

**Proof**: By induction on n. Base case (n=1): `p₁` is pure, so `p₁(s) = p₁(s)`. Inductive step: assume `P_{n-1}(s) = P_{n-1}(s)`. Then `P_n(s) = pₙ(P_{n-1}(s)) = pₙ(P_{n-1}(s))` since `pₙ` is pure and receives equal inputs. □

**Caveat**: This theorem holds only for pure processors. Processors with side effects (database writes, API calls) are not pure. For such processors, the theorem guarantees only that the state transformation logic is deterministic given equal inputs; it does not guarantee idempotency of side effects. Implementations SHOULD document which processors are pure and which have side effects.

**Theorem 4.4.3 (Error Accumulation Preservation)**

Under `Accumulate` error strategy, all errors are preserved:

```
∀P = p₁ ∘ ... ∘ pₙ, ∀s: PayloadState<T>:
  let result = P(s)
  in ∀e ∈ errors_thrown_during(P, s): e ∈ result.errors
```

**Proof**: By the accumulation rule in Algorithm 1, every caught error under `Accumulate` strategy is appended to `currentState.errors` via `addError`. By Axiom 4.1.3, `addError` preserves prior errors and appends the new error. By Invariant I1, prior error lists are never modified. Therefore, the final state's error list contains all accumulated errors in order. Under `FailFast`, the pipeline throws after the first error; the thrown `PipelineError` carries a state containing that single error. □

**Theorem 4.4.4 (Version Monotonicity)**

```
∀sequence of operations o₁, o₂, ..., oₙ on PayloadState:
  version(result(oᵢ)) < version(result(oᵢ₊₁))
```

**Proof**: By Invariant I2, every `transform` operation increments the version by exactly 1. By `revertToVersion` semantics, revert also increments the version. No data-transforming operation decrements or reuses a version number. □

**Scope**: This theorem applies to data-transforming operations (`transform`, `revertToVersion`). The `addError` operation, being metadata enrichment per Axiom 4.1.3, preserves the source version and is excluded from this monotonicity sequence.

**Theorem 4.4.5 (Hash Chain Integrity)**

For a sequence of transformations producing states s₁, s₂, ..., sₙ with Full retention:

```
∀i ∈ [2..n]:
  history[i-1].inputHash = history[i-2].outputHash
  ∧ history[i-1].outputHash = sᵢ.hash
```

The hash chain forms a verifiable sequence. Any tampering with intermediate states is detectable.

**Proof**: By construction in `transform` operation. Each transition records `inputHash = ps.hash` (the current state's hash) and `outputHash = SHA256(serialize(newData))`. The next transition uses the current state's hash as input, forming a chain. Any modification to an intermediate state changes its hash, breaking the chain. □

**Applicability**: This theorem holds only under `Full` retention policy. Under other policies, gaps in the hash chain are expected and documented by the retention policy metadata.

---

## 5. Data Preparation Object (DPO) Pattern

### 5.1 Motivation

Traditional approaches to input handling in web frameworks mix validation, sanitization, and transformation across controllers, models, and middleware. This scattering creates:

1. **Validation duplication**: The same field is validated in multiple locations.
2. **Implicit contracts**: The expected shape of input data is not declared.
3. **Late failure**: Invalid data reaches business logic before being rejected.

The DPO pattern consolidates input handling into a single, declarative construct that processes data at the system boundary.

### 5.2 Type Definition

```
data DPO<T> = DPO {
  raw          :: Map String Any,          -- Unprocessed input
  prepared     :: Maybe T,                 -- Processed result (if valid)
  errors       :: [ValidationError],       -- Accumulated validation errors
  processors   :: ProcessorConfiguration,  -- Declared processing rules
  isProcessed  :: Bool                     -- Whether process() has been called
}

data ProcessorConfiguration = ProcessorConfiguration {
  validators   :: [(FieldName, [Validator])],
  sanitizers   :: [(FieldName, [Sanitizer])],
  transformers :: [(FieldName, [Transformer])]
}
```

### 5.3 Processing Pipeline

DPO processing follows a fixed three-phase pipeline:

```
Phase 1: Sanitize  →  Clean raw input (trim, strip HTML, normalize Unicode)
Phase 2: Validate  →  Check constraints (required, format, range, custom)
Phase 3: Transform →  Convert to domain types (date parsing, enum mapping, hashing)
```

**Ordering Rationale**: Sanitization before validation ensures validators see cleaned input. Transformation after validation ensures only valid data is converted to domain types.

**Algorithm 3: DPO Processing**

```
function processDPO(dpo):
  current ← dpo.raw

  -- Phase 1: Sanitize
  for each (field, sanitizers) in dpo.processors.sanitizers:
    for each sanitizer in sanitizers:
      current[field] ← sanitizer.sanitize(current[field])

  -- Phase 2: Validate
  errors ← []
  for each (field, validators) in dpo.processors.validators:
    for each validator in validators:
      result ← validator.validate(current[field])
      if result.isError:
        errors ← errors ++ [ValidationError(field, result.message)]

  -- Phase 3: Transform (only if no errors)
  if errors is empty:
    for each (field, transformers) in dpo.processors.transformers:
      for each transformer in transformers:
        current[field] ← transformer.transform(current[field])
    return DPO { prepared = Just(construct<T>(current)), errors = [], isProcessed = true }
  else:
    return DPO { prepared = Nothing, errors = errors, isProcessed = true }
```

### 5.4 Declarative Configuration via Attributes

In languages supporting annotations/attributes (PHP 8.0+, Java, C#, Python), DPO fields declare their processing rules inline:

```php
final readonly class CreateUserDPO
{
    #[Sanitize(processors: ['trim', 'strip_tags'])]
    #[Validate(processors: ['required', 'length:2,100'])]
    public string $name;

    #[Sanitize(processors: ['trim', 'lowercase'])]
    #[Validate(processors: ['required', 'email'])]
    public string $email;

    #[Validate(processors: ['required', 'min:8', 'password_strength'])]
    #[Transform(processors: ['hash_password'])]
    public string $password;

    #[Validate(processors: ['required', 'date_format:Y-m-d'])]
    #[Transform(processors: ['to_datetime'])]
    public DateTimeImmutable $birthDate;
}
```

### 5.5 Integration with PayloadState

```
DPO.process() → if valid → PayloadState.create(DPO.prepared)
                 if invalid → Protocol.encodeErrors(DPO.errors)
```

The DPO acts as a gateway: only validated and transformed data enters the immutable PayloadState. This guarantees that all data within the processing pipeline satisfies declared constraints.

### 5.6 DPO vs. DTO

| Aspect | DPO (Data Preparation Object) | DTO (Data Transfer Object) |
|--------|------------------------------|---------------------------|
| Behavior | Active — validates, sanitizes, transforms | Passive — carries data |
| Validation | Built-in, declarative | External, separate concern |
| When used | System boundary (input) | Inter-process communication |
| Immutability | Immutable structure; processing operates on internal copy of raw data | Typically immutable |
| Error handling | Accumulates validation errors | No error concept |

---

## 6. Conformance Levels

### 6.1 Overview

ARFA defines three conformance levels. Each level builds on the previous:

| Level | Name | Async Required | Non-blocking Runtime | Use Case |
|-------|------|---------------|---------------------|----------|
| 1 | **Core** | No | No | Traditional request/response (PHP-FPM, mod_php) |
| 2 | **Reactive** | Yes | Yes | Concurrent I/O within a single request |
| 3 | **Full** | Yes | Yes + Worker Mode | Long-lived processes, WebSocket, streaming |

### 6.2 Core Conformance (Level 1)

**Requirements**:

- PayloadState with all invariants (§4.2.2). REQUIRED.
- ProcessorPipeline with synchronous execution (Algorithm 1). REQUIRED.
- DPO pattern (§5). REQUIRED.
- Protocol Abstraction for request/response protocols (HTTP, CLI, gRPC unary, GraphQL query/mutation). REQUIRED.
- Adaptive Control with per-request metric collection. RECOMMENDED.
- Observability with synchronous export. RECOMMENDED.
- State history with configurable retention policy. RECOMMENDED.

**Runtime**: Any PHP 8.4+ environment (PHP-FPM, Apache mod_php, CLI). No extensions required.

**External Dependencies**: None. Core conformance is achievable with zero external dependencies.

**Concurrency Model**: None. Each request executes sequentially. Immutability guarantees hold trivially since there is no concurrent access within a single request.

**Pipeline Signature**:

```php
interface Processor
{
    public function process(PayloadState $state): PayloadState;
}
```

### 6.3 Reactive Conformance (Level 2)

**Requirements**: All of Core, plus:

- Future/Promise type satisfying resolution, composition, and error propagation (§4.3.2). REQUIRED.
- Non-blocking event loop. REQUIRED.
- Concurrent pipeline execution (Algorithm 2). REQUIRED.
- Non-blocking I/O drivers for database, HTTP client, filesystem. REQUIRED.

**Runtime**: Requires a non-blocking event loop. Verified implementations:

- **PHP**: Revolt event loop + Fibers (PHP 8.1+). Amp v3 for higher-level abstractions.
- **PHP (alternative)**: Swoole/OpenSwoole coroutines with built-in async I/O.
- **Java**: Project Reactor, Vert.x, or virtual threads (JDK 21+).
- **Rust**: Tokio runtime.
- **JavaScript/TypeScript**: Native async/await with event loop.

**External Dependencies**: The event loop library is a REQUIRED dependency at this conformance level. Implementations MUST document this dependency explicitly.

**Critical Constraint — Blocking I/O Contamination**:

In cooperative concurrency models (PHP Fibers, Kotlin coroutines), a single blocking I/O call blocks the entire event loop thread, defeating concurrency for all fibers/coroutines on that thread. Implementations at Reactive conformance MUST:

1. Use non-blocking I/O drivers for ALL external communication (database, HTTP, filesystem, Redis).
2. Document which standard library functions are blocking and MUST be avoided.
3. Provide detection mechanisms (via observability) for accidental blocking calls.

**Pipeline Signature** (PHP example):

```php
use Amp\Future;

interface AsyncProcessor
{
    public function process(PayloadState $state): Future;
    // Future resolves to PayloadState
}
```

### 6.4 Full Conformance (Level 3)

**Requirements**: All of Reactive, plus:

- Worker mode runtime (long-lived process). REQUIRED.
- WebSocket, SSE, and bidirectional streaming support. REQUIRED.
- Cross-request metric persistence (shared memory, Redis, or equivalent). REQUIRED.
- Adaptive Control with cross-request reconfiguration. REQUIRED.

**Runtime**: Requires a worker-mode server:

- **PHP**: Swoole, RoadRunner, FrankenPHP (worker mode), or Amp HTTP Server.
- **Java**: Any application server with persistent processes.
- **Node.js**: Native (long-lived process by default).

**Why Worker Mode**: PHP's traditional shared-nothing model (PHP-FPM) destroys all in-memory state after each request. Adaptive Control requires metric accumulation across requests, which needs either a persistent process or external storage.

### 6.5 Conformance Matrix

| Feature | Core | Reactive | Full |
|---------|------|----------|------|
| PayloadState (immutable) | ✅ | ✅ | ✅ |
| DPO pattern | ✅ | ✅ | ✅ |
| Synchronous pipeline | ✅ | ✅ | ✅ |
| Asynchronous pipeline | ❌ | ✅ | ✅ |
| Protocol: HTTP, CLI | ✅ | ✅ | ✅ |
| Protocol: gRPC (unary), GraphQL (query/mutation) | ✅ | ✅ | ✅ |
| Protocol: gRPC (streaming) | ❌ | ❌ | ✅ |
| Protocol: GraphQL (subscriptions) | ❌ | ❌ | ✅ |
| Protocol: WebSocket, SSE | ❌ | ❌ | ✅ |
| Per-request metrics | ✅ | ✅ | ✅ |
| Cross-request adaptation | ❌ | ❌ | ✅ |
| Observability (sync export) | ✅ | ✅ | ✅ |
| Observability (async export) | ❌ | ✅ | ✅ |
| Zero external dependencies | ✅ | ❌ | ❌ |
| Non-blocking I/O required | ❌ | ✅ | ✅ |
| Worker mode required | ❌ | ❌ | ✅ |

---

## 7. Protocol Abstraction Layer

### 7.1 Abstract Request/Response

```
data Request = Request {
  protocol   :: Protocol,
  method     :: String,
  path       :: String,
  headers    :: Map String [String],
  body       :: ByteStream,
  attributes :: Map String Any
}

data Response = Response {
  statusCode :: Int,
  headers    :: Map String [String],
  body       :: ByteStream
}

data Protocol = HTTP | GRPC | GraphQL | WebSocket | SSE | CLI
```

### 7.2 Protocol Adapters

Each supported protocol provides an adapter that converts protocol-specific messages to/from the abstract Request/Response:

```
class ProtocolAdapter where
  decode :: ProtocolMessage → Request
  encode :: Response → ProtocolMessage
```

**Adapter Implementations**:

| Protocol | decode | encode |
|----------|--------|--------|
| HTTP | Parse PSR-7 ServerRequest → Request | Response → PSR-7 Response |
| gRPC | Protobuf message + metadata → Request | Response → Protobuf + status |
| GraphQL | Parse query/mutation → Request | Response → JSON result |
| WebSocket | Frame → Request | Response → Frame |
| SSE | GET request → Request | Response → Event stream |
| CLI | argv + stdin → Request | Response → stdout + exit code |

### 7.3 Protocol-Specific Normalization

**Method Normalization**:

| Protocol | Raw | Normalized |
|----------|-----|-----------|
| HTTP | GET, POST, PUT, DELETE | Uppercase (GET, POST) |
| gRPC | GetUser, CreateUser | Case-sensitive (as declared) |
| GraphQL | query, mutation, subscription | Lowercase |
| WebSocket | connect, message, disconnect | Lowercase |
| CLI | migrate, cache:clear | Case-sensitive |

**Path Normalization**:

- Leading slash: Always present for HTTP, WebSocket, SSE.
- Trailing slash: Removed (except root `/`).
- Double slashes: Collapsed to single.
- URL encoding: Decoded.

### 7.4 Router Integration

The Router operates on abstract Requests, enabling a single routing table for multiple protocols:

```php
$router->register(
    protocol: Protocol::HTTP,
    method: 'GET',
    path: '/api/users/{id}',
    handler: UserController::class . '::show'
);

$router->register(
    protocol: Protocol::GRPC,
    method: 'GetUser',
    path: 'UserService',
    handler: UserGrpcHandler::class . '::getUser'
);

// Same handler, different protocol entry points
```

### 7.5 Routing Algorithm

ARFA's reference router uses an Adaptive Radix Tree (ART) for route matching:

**Algorithm 4: Route Matching**

```
function match(request):
  tree ← routeTree[request.protocol]
  node ← tree.root
  segments ← split(request.path, '/')

  for each segment in segments:
    if node.children[segment] exists:
      node ← node.children[segment]       -- Static match: O(1)
    else if node.paramChild exists:
      node ← node.paramChild              -- Parameter match: O(1)
      capturedParams ← capturedParams ++ [(node.paramName, segment)]
    else if node.wildcardChild exists:
      node ← node.wildcardChild           -- Wildcard match: O(1)
      break
    else:
      return NoMatch

  if node.hasHandler(request.method):
    return Match(node.handler, capturedParams)
  else:
    return MethodNotAllowed(node.allowedMethods)
```

**Complexity**: O(k) where k = number of path segments. Independent of the total number of registered routes.

---

## 8. Resilience and Fault Tolerance

### 8.1 Circuit Breaker

ARFA integrates the Circuit Breaker pattern (Nygard, 2007) as a first-class pipeline concern.

**States**:

```
data CircuitState = Closed | Open | HalfOpen

transition :: CircuitState → CircuitEvent → CircuitState
transition Closed   (FailureCountExceeded threshold) = Open
transition Open     (TimeoutExpired)                  = HalfOpen
transition HalfOpen Success                           = Closed
transition HalfOpen Failure                           = Open
```

**Configuration**:

```
data CircuitBreakerConfig = CircuitBreakerConfig {
  failureThreshold   :: Int,          -- Failures before opening
  successThreshold   :: Int,          -- Successes in half-open before closing
  timeout            :: Duration,     -- Time before half-open attempt
  monitoredErrors    :: [ErrorType],  -- Which errors count as failures
  fallback           :: Maybe (PayloadState → PayloadState)
}
```

### 8.2 Rate Limiter

**Supported Algorithms**:

1. **Token Bucket**: Smooth rate limiting with burst allowance. Suited for API rate limits.
2. **Leaky Bucket**: Constant drain rate. Suited for queue processing and traffic shaping.
3. **Fixed Window**: Count requests per fixed time interval. Simple to implement; susceptible to boundary burst.
4. **Sliding Window**: Weighted average of current and previous fixed windows. Smooths boundary burst at minimal cost.
5. **Sliding Log**: Exact per-request timestamp tracking. Most accurate; highest memory cost — O(n) per tracked window.

**Integration Point**: Rate limiting operates at the Protocol layer (before DPO processing) or at the Pipeline level (around specific processors).

### 8.3 Retry with Backoff

**Algorithm 5: Exponential Backoff with Jitter**

```
function retryWithBackoff(operation, maxRetries, baseDelay):
  for attempt in 1..maxRetries:
    try:
      return operation()
    catch TransientError as e:
      if attempt = maxRetries:
        throw e
      delay ← baseDelay × 2^(attempt - 1)
      jitter ← random(0, delay × 0.1)    -- 10% jitter
      sleep(delay + jitter)
```

**Jitter Rationale**: Without jitter, retrying clients synchronize ("thundering herd"). Jitter distributes retry attempts across a time window, reducing peak load on the failing service.

### 8.4 Resilience Composition

Resilience patterns compose around processors:

```
Processor
  → wrapped in CircuitBreaker
    → wrapped in RateLimiter
      → wrapped in Retry
        → wrapped in Timeout
```

Each wrapper is a decorator that adds resilience behavior without modifying the processor's logic. This follows the Decorator pattern and preserves the Processor interface.

---

## 9. Adaptive Control System

### 9.1 Architecture

The Adaptive Control system is a feedback loop:

```
┌──────────┐    metrics    ┌─────────────┐   reconfigure   ┌──────────┐
│ Pipeline │ ───────────→ │  Evaluator   │ ──────────────→ │ Pipeline │
│ (run N)  │              │ (thresholds) │                 │ (run N+1)│
└──────────┘              └─────────────┘                 └──────────┘
```

### 9.2 Metric Collection

**Metrics collected per pipeline execution**:

| Metric | Type | Unit | Description |
|--------|------|------|-------------|
| `pipeline.duration` | Histogram | milliseconds | Total pipeline execution time |
| `processor.{name}.duration` | Histogram | milliseconds | Per-processor execution time |
| `processor.{name}.success` | Counter | count | Successful processor executions |
| `processor.{name}.failure` | Counter | count | Failed processor executions |
| `pipeline.state.version` | Gauge | count | Final state version |
| `pipeline.errors.count` | Counter | count | Accumulated errors |

### 9.3 Threshold Rules

Adaptation is triggered by threshold rules, not by learned models. Rules are explicit, configurable, and auditable:

```
data ThresholdRule = ThresholdRule {
  metric    :: MetricName,
  condition :: Condition,
  action    :: AdaptationAction
}

data Condition =
    GreaterThan Float
  | LessThan Float
  | PercentileExceeds Percentile Float
  | ErrorRateExceeds Float
  | WindowAverage Duration Float

data AdaptationAction =
    EnableCircuitBreaker ProcessorName
  | AdjustTimeout ProcessorName Duration
  | SkipProcessor ProcessorName
  | ScaleWorkerPool Int
  | SwitchCacheStrategy CacheStrategy
  | EmitAlert AlertLevel String
```

**Example Rules**:

```
Rule 1: IF processor.enrichment.duration P95 > 200ms
         THEN AdjustTimeout "enrichment" 300ms

Rule 2: IF processor.payment.failure_rate > 0.05
         THEN EnableCircuitBreaker "payment"

Rule 3: IF pipeline.duration P99 > 500ms
         THEN SkipProcessor "analytics" (non-critical)
```

### 9.4 Evaluation Algorithm

**Algorithm 6: Threshold Evaluation**

```
function evaluate(metrics, rules):
  actions ← []
  for each rule in rules:
    value ← computeMetric(metrics, rule.metric, rule.condition.window)
    if rule.condition.matches(value):
      actions ← actions ++ [rule.action]
  return actions

function apply(actions, pipelineConfig):
  newConfig ← pipelineConfig
  for each action in actions:
    newConfig ← action.applyTo(newConfig)
  return newConfig
```

**Evaluation Frequency**:

- Core conformance: Per-request (metrics collected and evaluated after each request).
- Full conformance: Per-window (metrics aggregated over a time window, evaluated periodically).

### 9.5 What Adaptive Control Is NOT

To prevent mischaracterization:

1. **Not machine learning**: There is no model training, gradient descent, or statistical learning. Rules are written by operators.
2. **Not self-healing**: The system does not diagnose root causes. It applies predefined mitigations when thresholds are breached.
3. **Not autonomous**: All rules are explicitly configured. The system does not generate new rules.
4. **Not real-time optimization**: Adaptations apply to subsequent executions, not the current one.

This is a **feedback control loop** in the sense of control theory: measure → compare against setpoint → actuate. The "intelligence" is in the rule configuration, not in the system.

---

## 10. Observability

### 10.1 Three Pillars

ARFA mandates observability across three dimensions:

**Traces**: Distributed tracing following OpenTelemetry semantic conventions. Each pipeline execution creates a trace. Each processor execution creates a span within the trace.

**Metrics**: Numerical measurements exported to monitoring backends. See §9.2 for collected metrics.

**Logs**: Structured log entries (JSON) with correlation IDs linking to traces.

### 10.2 Trace Structure

```
Trace: pipeline-execution-{correlationId}
├── Span: protocol.decode
├── Span: dpo.process
│   ├── Span: sanitize
│   ├── Span: validate
│   └── Span: transform
├── Span: pipeline.execute
│   ├── Span: processor.authentication
│   ├── Span: processor.authorization
│   ├── Span: processor.business-logic
│   └── Span: processor.persistence
├── Span: adaptive-control.evaluate
└── Span: protocol.encode
```

### 10.3 Overhead Budget

Observability MUST NOT degrade application performance beyond configurable bounds. The following are **design targets**; actual overhead depends on implementation quality, sampling rate, and export strategy:

| Conformance | Target Overhead | Rationale |
|-------------|----------------|-----------|
| Core | ≤ 8% of request latency P50 | Synchronous metric collection and export within request lifecycle |
| Reactive | ≤ 5% of request latency P50 | Metric export offloaded to separate fiber |
| Full | ≤ 3% of request latency P50 | Buffered collection with periodic async flush in worker process |

**Measurement Method**: A/B comparison of identical workloads with observability enabled vs. disabled, using the same hardware and runtime configuration.

**Implementation Techniques**:

- Buffered metric collection (flush periodically, not per-operation).
- Sampling for high-volume traces (configurable sampling rate).
- Async export via separate fiber/coroutine (Reactive/Full only).

### 10.4 Sensitive Data Protection

Observability MUST NOT leak sensitive data:

- Field-level redaction for configured sensitive fields (passwords, tokens, PII).
- Log sanitization before export.
- Trace attribute filtering.

---

## 11. Performance Characteristics

### 11.1 Methodology

All performance claims in this specification are relative and methodology-dependent. Implementations MUST publish benchmarks with:

1. **Hardware specification**: CPU, memory, OS version.
2. **Runtime configuration**: PHP version, extensions, opcache settings, worker count.
3. **Workload description**: Number of pipeline stages, data payload size, I/O dependencies.
4. **Measurement tool**: wrk, k6, ab, or equivalent with configuration.
5. **Comparison baseline**: Equivalent logic without ARFA abstractions.

### 11.2 Complexity Summary

| Operation | Time Complexity | Space Complexity |
|-----------|----------------|-----------------|
| PayloadState.create | O(1) | O(s) where s = data size |
| PayloadState.transform | O(1) amortized + O(c) retention | O(δ) where δ = changed data |
| PayloadState.get | O(1) | O(1) |
| PayloadState.revertToVersion | O(h) where h = history length | O(s) |
| Pipeline.execute (n processors) | O(n × p) where p = avg processor cost | O(n × δ) |
| Route matching | O(k) where k = path segments | O(1) |
| DPO.process | O(f × v) where f = fields, v = validators | O(f) |
| Threshold evaluation | O(r) where r = number of rules | O(1) |

### 11.3 Expected Overhead

The immutability model introduces overhead relative to mutable equivalents:

| Source | Expected Overhead | Mitigation |
|--------|------------------|------------|
| State copy per transformation | 1–5% | Runtime CoW semantics |
| Hash computation (SHA-256) | 2–8% per state | Disable for non-audited pipelines |
| History retention (Full) | O(n × s) memory | Use Bounded or Sampled policy |
| History retention (Disabled) | 0% | No overhead |
| Metric collection | 1–3% | Buffered collection |
| Trace span creation | 1–2% | Sampling |

**Total estimated overhead**: 5–18% relative to equivalent mutable implementation, depending on configuration. This is the trade-off for immutability, auditability, and observability.

### 11.4 Runtime-Specific Considerations

**PHP 8.4+ with PHP-FPM (Core Conformance)**:

- Request lifecycle: bootstrap → execute → teardown. No state persists between requests.
- OPcache eliminates PHP compilation overhead. JIT (PHP 8.0+) accelerates hot paths.
- Array CoW provides implicit structural sharing for PayloadState data.
- Typical throughput: depends entirely on pipeline complexity and I/O. Framework overhead is constant per request.

**PHP 8.4+ with Revolt/Fibers (Reactive Conformance)**:

- Fibers provide cooperative concurrency within a single request.
- Non-blocking I/O drivers (amphp/mysql, amphp/postgres, amphp/http-client) are REQUIRED.
- All standard `file_get_contents()`, `PDO::query()`, and similar blocking functions MUST be replaced with non-blocking equivalents.
- Typical concurrent requests per process: limited by event loop capacity and memory.

**PHP with Swoole/RoadRunner (Full Conformance)**:

- Worker-mode processes persist between requests, enabling in-memory metric accumulation.
- Swoole provides built-in coroutines with automatic I/O non-blocking for most PHP functions.
- RoadRunner uses PHP workers communicating via Goridge protocol.
- Memory management requires attention: long-lived processes may leak memory if state is not properly released.

---

## 12. Security Considerations

### 12.1 Input Validation

The DPO pattern provides defense-in-depth at the system boundary:

1. **Sanitization**: Removes or escapes potentially dangerous input (XSS, SQL injection vectors).
2. **Validation**: Rejects input that does not match declared constraints.
3. **Transformation**: Converts validated input to type-safe domain objects.

This three-phase approach ensures that data entering the pipeline is structurally and semantically valid.

### 12.2 Immutability and Tamper Resistance

PayloadState immutability prevents:

1. **State corruption**: Once created, state cannot be modified by any component.
2. **Race conditions**: Concurrent access is safe without locks (Theorem 4.4.1).
3. **Audit trail tampering**: Hash chain integrity (Theorem 4.4.5) enables detection of unauthorized modifications.

### 12.3 Error Information Disclosure

Error responses MUST NOT expose internal implementation details:

- Stack traces MUST be suppressed in production.
- Internal state MUST NOT be serialized in error responses.
- Validation error messages SHOULD reference field names and constraints, not internal code paths.

### 12.4 Rate Limiting and Denial of Service

Rate limiting (§8.2) provides protection against:

- API abuse and credential stuffing.
- Resource exhaustion via expensive pipeline executions.
- Thundering herd amplification during outages.

### 12.5 Sensitive Data in State History

PayloadState history MAY contain sensitive data (pre-hashing passwords, PII). Implementations MUST:

1. Apply field-level encryption for sensitive history entries.
2. Respect data retention policies (GDPR, LGPD) for persisted state histories.
3. Provide mechanisms to purge historical state for specific entities.

---

## 13. Implementation Requirements

### 13.1 Language Requirements

Implementations require a host language supporting:

| Requirement | Core | Reactive | Full |
|-------------|------|----------|------|
| Immutable value types | REQUIRED | REQUIRED | REQUIRED |
| First-class functions | REQUIRED | REQUIRED | REQUIRED |
| Generic types or equivalent | RECOMMENDED | RECOMMENDED | RECOMMENDED |
| Attribute/annotation system | RECOMMENDED | RECOMMENDED | RECOMMENDED |
| Cooperative concurrency | — | REQUIRED | REQUIRED |
| Non-blocking I/O | — | REQUIRED | REQUIRED |
| Event loop | — | REQUIRED | REQUIRED |
| Persistent process model | — | — | REQUIRED |

### 13.2 PHP 8.4+ Specific Requirements

The reference implementation (KaririCode Framework) uses PHP 8.4+ features:

| PHP Feature | Version | ARFA Usage |
|-------------|---------|------------|
| `readonly class` | 8.2 | PayloadState, DPO |
| `readonly` properties | 8.1 | All value objects |
| Property hooks (`get`/`set`) | 8.4 | Computed properties, validation |
| Asymmetric visibility | 8.4 | `public private(set)` for controlled mutation |
| Fibers | 8.1 | Reactive conformance cooperative concurrency |
| Enums | 8.1 | Protocol, ErrorStrategy, CircuitState |
| Attributes | 8.0 | DPO field configuration, route declaration |
| Named arguments | 8.0 | Configuration clarity |
| Match expressions | 8.0 | State machine transitions |
| Union/intersection types | 8.0/8.1 | Type safety |

**Property Hooks and Immutability**: PHP 8.4 property hooks are incompatible with `readonly`. For PayloadState, use `readonly class` (all properties readonly by default). For DPO fields that need computed access, use property hooks on non-readonly properties with `private(set)` visibility.

**Future Language Direction**: The PHP True Async RFC (internals discussion, 2025) proposes structured concurrency primitives that may supersede or complement the Fiber API. If adopted, this could affect Reactive conformance implementations. Implementations SHOULD design their async abstraction layer to be swappable between Revolt/Fibers and any future native async runtime. Monitor https://wiki.php.net/rfc for updates.

### 13.3 Testing Requirements

| Test Category | Requirement |
|---------------|-------------|
| PayloadState immutability | MUST verify that transform() returns a new instance |
| PayloadState hash integrity | MUST verify hash chain for Full retention |
| Pipeline determinism | MUST verify identical output for identical input (pure processors) |
| Error accumulation | MUST verify all errors preserved under Accumulate strategy |
| Circuit breaker transitions | MUST verify state machine correctness |
| DPO validation | MUST verify reject/accept for boundary inputs |
| Protocol adapter round-trip | MUST verify decode(encode(response)) preserves semantics |

### 13.4 Documentation Requirements

Implementations MUST document:

1. Conformance level claimed (Core, Reactive, or Full).
2. Runtime dependencies required for the claimed level.
3. Blocking I/O functions to avoid (for Reactive/Full).
4. Benchmark results following §11.1 methodology.
5. Retention policy configuration and its implications for auditability.

---

## 14. References

### 14.1 Normative References

[RFC2119] Bradner, S., "Key words for use in RFCs to Indicate Requirement Levels", BCP 14, RFC 2119, March 1997.

[OTEL] OpenTelemetry Specification, https://opentelemetry.io/docs/specs/otel/

### 14.2 Informative References

[FOWLER-ES] Fowler, M., "Event Sourcing", martinfowler.com, 2005.

[NYGARD-RELEASE] Nygard, M., "Release It! Design and Deploy Production-Ready Software", 2nd Edition, Pragmatic Bookshelf, 2018.

[HOHPE-EIP] Hohpe, G., Woolf, B., "Enterprise Integration Patterns", Addison-Wesley, 2003.

[OKASAKI-FP] Okasaki, C., "Purely Functional Data Structures", Cambridge University Press, 1999.

[HEWITT-ACTORS] Hewitt, C., Bishop, P., Steiger, R., "A Universal Modular Actor Formalism for Artificial Intelligence", IJCAI, 1973.

[REACTIVE-STREAMS] Reactive Streams Initiative, https://www.reactive-streams.org/, 2014.

[MARTIN-CLEAN] Martin, R.C., "Clean Architecture", Prentice Hall, 2017.

[CWALINA-FDG] Cwalina, K., Abrams, B., "Framework Design Guidelines", 3rd Edition, Addison-Wesley, 2020.

[PHP-FIBERS] PHP RFC: Fibers, https://wiki.php.net/rfc/fibers

[REVOLT] Revolt Event Loop, https://revolt.run/

[AMPHP] AMPHP Framework, https://amphp.org/

[PHP-TRUE-ASYNC] PHP RFC: True Async (Discussion), https://externals.io/message/126537

---

## 15. Appendices

### Appendix A: Algorithm Summary

| # | Name | Section | Complexity |
|---|------|---------|-----------|
| 1 | Pipeline Execution (Core) | §4.3.2 | O(n × p) |
| 2 | Pipeline Execution (Reactive) | §4.3.2 | O(n × p) |
| 3 | DPO Processing | §5.3 | O(f × v) |
| 4 | Route Matching (ART) | §7.5 | O(k) |
| 5 | Exponential Backoff with Jitter | §8.3 | O(r) where r = retries |
| 6 | Threshold Evaluation | §9.4 | O(r) where r = rules |
| 7 | State Version Revert | §4.2.3 | O(h) where h = history length |

### Appendix B: Theorem Summary

| # | Name | Section | Dependencies |
|---|------|---------|-------------|
| 4.4.1 | Concurrent Read Safety | §4.4 | Invariant I1 |
| 4.4.2 | Pipeline Determinism | §4.4 | Axiom 4.1.2, processor purity |
| 4.4.3 | Error Accumulation Preservation | §4.4 | Axiom 4.1.3, Algorithm 1 |
| 4.4.4 | Version Monotonicity | §4.4 | Invariant I2, transform/revert semantics |
| 4.4.5 | Hash Chain Integrity | §4.4 | Invariant I4, Full retention policy |

### Appendix C: PHP 8.4+ Reference Implementation Sketch

**PayloadState**:

```php
final readonly class PayloadState
{
    public mixed $data;
    public array $metadata;
    public array $errors;
    public array $history;
    public RetentionPolicy $retentionPolicy;
    public int $version;
    public int $timestamp;
    public string $hash;

    public function __construct(
        mixed $data,
        array $metadata = [],
        array $errors = [],
        array $history = [],
        RetentionPolicy $retentionPolicy = new FullRetention(),
        int $version = 1,
        ?int $timestamp = null,
        ?string $hash = null,
    ) {
        $this->data = $data;
        $this->metadata = $metadata;
        $this->errors = $errors;
        $this->history = $history;
        $this->retentionPolicy = $retentionPolicy;
        $this->version = $version;
        $this->timestamp = $timestamp ?? hrtime(true);
        $this->hash = $hash ?? hash('sha256', serialize($data));
    }

    public function transform(Closure $transformer): self
    {
        $newData = $transformer($this->data);
        $newHash = hash('sha256', serialize($newData));
        $now = hrtime(true);

        $transition = new StateTransition(
            timestamp: $now,
            inputHash: $this->hash,
            outputHash: $newHash,
            version: $this->version + 1,
            snapshot: $newData,
        );

        return new self(
            data: $newData,
            metadata: $this->metadata,      // Shared via CoW
            errors: $this->errors,           // Shared via CoW
            history: $this->retentionPolicy->retain([...$this->history, $transition]),
            retentionPolicy: $this->retentionPolicy,
            version: $this->version + 1,
            timestamp: $now,
            hash: $newHash,
        );
    }

    public function with(string $key, mixed $value): self
    {
        return $this->transform(function (mixed $data) use ($key, $value): mixed {
            if (is_array($data)) {
                return [...$data, $key => $value];
            }
            throw new InvalidArgumentException('with() requires array data');
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!is_array($this->data)) {
            throw new InvalidArgumentException('get() requires array data');
        }

        return $this->data[$key] ?? $default;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function addError(ProcessingError $error): self
    {
        return new self(
            data: $this->data,
            metadata: $this->metadata,
            errors: [...$this->errors, $error],
            history: $this->history,
            retentionPolicy: $this->retentionPolicy,
            version: $this->version,         // Error addition does NOT increment version
            timestamp: $this->timestamp,
            hash: $this->hash,
        );
    }
}
```

**DPO with Attributes**:

```php
final readonly class CreateNotificationDPO
{
    #[Sanitize(processors: ['trim'])]
    #[Validate(processors: ['required', 'uuid'])]
    public string $tenantId;

    #[Sanitize(processors: ['trim'])]
    #[Validate(processors: ['required', 'in:email,sms,push,whatsapp'])]
    public string $channel;

    #[Sanitize(processors: ['trim', 'strip_tags'])]
    #[Validate(processors: ['required', 'length:1,500'])]
    public string $to;

    #[Validate(processors: ['required', 'json'])]
    public string $payload;
}
```

**Pipeline Execution (Core)**:

```php
final class SyncPipeline
{
    /** @param list<Processor> $processors */
    public function __construct(
        private readonly array $processors,
        private readonly ErrorStrategy $errorStrategy = ErrorStrategy::Accumulate,
        /** @var null|Closure(ProcessingException): ErrorAction */
        private readonly ?Closure $customHandler = null,
    ) {
        if ($this->errorStrategy === ErrorStrategy::Custom && $this->customHandler === null) {
            throw new InvalidArgumentException(
                'Custom error strategy requires a non-null customHandler'
            );
        }
    }

    public function execute(PayloadState $state): PayloadState
    {
        $current = $state;

        foreach ($this->processors as $processor) {
            try {
                $current = $processor->process($current);
            } catch (ProcessingException $e) {
                $current = match ($this->errorStrategy) {
                    ErrorStrategy::FailFast => throw $e,
                    ErrorStrategy::Accumulate => $current->addError(
                        new ProcessingError($processor::class, $e->getMessage())
                    ),
                    ErrorStrategy::Custom => match (($this->customHandler)($e)) {
                        ErrorAction::Continue => $current->addError(
                            new ProcessingError($processor::class, $e->getMessage())
                        ),
                        ErrorAction::Halt => throw $e,
                        ErrorAction::Skip => $current,
                    },
                };
            }
        }

        return $current;
    }
}
```

### Appendix D: Conformance Checklist

Implementations claiming ARFA conformance MUST complete this checklist:

**Core Conformance**:

- [ ] PayloadState is immutable (verified by attempting mutation in tests)
- [ ] PayloadState.transform() returns a new instance
- [ ] PayloadState.version increments monotonically
- [ ] PayloadState.hash matches SHA-256 of serialized data
- [ ] Hash chain is valid under Full retention policy
- [ ] DPO rejects invalid input before PayloadState creation
- [ ] DPO sanitize → validate → transform ordering is enforced
- [ ] Pipeline executes processors in declared order
- [ ] Error accumulation preserves all errors under Accumulate strategy
- [ ] FailFast strategy halts on first error
- [ ] Custom ErrorStrategy delegates to handler; all ErrorAction variants respected
- [ ] Protocol adapter decode/encode round-trips correctly
- [ ] Observability metrics are collected per pipeline execution

**Reactive Conformance** (all of Core, plus):

- [ ] Non-blocking event loop is operational
- [ ] Future/Promise composition is associative
- [ ] No blocking I/O calls in the pipeline path
- [ ] Concurrent pipeline execution produces correct results
- [ ] Error propagation through Future chain is correct
- [ ] Runtime dependency (event loop library) is documented

**Full Conformance** (all of Reactive, plus):

- [ ] Worker-mode runtime persists metrics across requests
- [ ] Adaptive Control evaluates threshold rules correctly
- [ ] Adaptive Control reconfigures pipeline for subsequent executions
- [ ] WebSocket/SSE connections are maintained across messages
- [ ] Memory does not grow unbounded over time (leak test)

---

## Document Metadata

```
Title:    ARFA — Adaptive Reactive Flow Architecture
Version:  1.3
Status:   Final Release
Date:     February 2026
Pages:    ~95
Sections: 15 + 4 Appendices
Axioms:   3
Theorems: 5
Algorithms: 7
Conformance Levels: 3
```

---

**END OF SPECIFICATION**
