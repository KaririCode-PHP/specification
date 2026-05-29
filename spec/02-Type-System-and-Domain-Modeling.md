# KaririCode Specification V4.3.2 — Part II — Type System & Domain Modeling

> **KaririCode Specification V4.3.2 · ARFA 1.3** — §5–§12: Type Taxonomy, Illegal States, Aggregates, Error Handling, Serialization & Reconstitution, Enums, Property Hooks, Concurrency & State Safety. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 5. Type Taxonomy

Three mutually exclusive categories, each mapped to its canonical lineage. Resolves E-008, E-013, E-025.

### 5.1 DPO — Data Preparation Object  *(canonical: Command / Input Model / Parameter Object)*

An immutable, self-validating **input model** used to carry already-prepared data across a boundary. Its lineage is the **Command** (CQRS), **Input/Form Model**, and **Parameter Object** — *not* Fowler's serialization-oriented DTO; the DPO deliberately adds validation and immutability and is not built to be a generic wire format. Preparation (Sanitize → Validate → Transform) happens via attributes *before* construction. Zero behavior.

```php
final readonly class CreateUserInput
{
    public function __construct(
        #[Sanitize(TrimSanitizer::class)]
        #[Validate(Required::class, EmailFormat::class)]
        public string $email,

        #[Sanitize(TrimSanitizer::class)]
        #[Validate(Required::class, MinLength::class, maxLength: 100)]
        public string $name,
    ) {}
}
```

**Rules.** No methods except `__construct`. No `toArray()`/`fromArray()`/`jsonSerialize()` (§9). No `set` hooks. `get` hooks only for pure derivations.

### 5.2 Value Object  *(canonical: Evans/Fowler Value Object)*

Immutable; **identity by value**; equality by attribute. Validation in a private constructor; named constructors allowed (E-004). The primary tool for *making illegal states unrepresentable* (§6).

```php
final readonly class EmailAddress
{
    private function __construct(public string $address)
    {
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email: {$address}");
        }
    }

    public static function from(string $address): self
    {
        return new self($address);
    }

    // Computed property via get hook (valid on readonly classes)
    public string $domain {
        get => substr(strrchr($this->address, '@'), 1) ?: '';
    }

    public function equals(self $other): bool
    {
        return $this->address === $other->address;
    }
}
```

### 5.3 Entity  *(canonical: Evans Entity)*

**Identity by ID**; controlled, lifecycle-bound mutation via methods; `private(set)` asymmetric visibility; `set` hooks may validate on assignment. Rich behavior. **Avoid the Anemic Domain Model** (Fowler): behavior belongs with the data it governs.

```php
final class Order
{
    public private(set) OrderStatus $status = OrderStatus::Draft;

    public function canConfirm(): bool
    {
        return $this->status === OrderStatus::Draft;
    }

    public function confirm(): void
    {
        // State-transition guard: a checkable precondition → fail fast (§8.5).
        if (!$this->canConfirm()) {
            throw new InvalidOrderState('Only draft orders can be confirmed.');
        }
        $this->status = OrderStatus::Confirmed;
    }
}
```

### 5.4 Decision Matrix

| Characteristic | DPO | Value Object | Entity |
|---|---|---|---|
| Canonical term | Command / Input Model | Value Object | Entity |
| PHP keyword | `final readonly class` | `final readonly class` | `final class` |
| Mutability | Immutable | Immutable | Controlled mutation |
| Identity | None (transient) | By value | By ID |
| Behavior | None | Derived only | Rich domain logic |
| `set` hooks | **Prohibited** | **Prohibited** | Validation on assign |
| Named constructors | No | Yes (`::from`, `::of`) | No (use factories/DI) |
| Serialization methods | **Prohibited** | **Prohibited** | **Prohibited** |

## 6. Make Illegal States Unrepresentable

The highest-leverage type rule. Where a primitive can hold invalid data, introduce a type that cannot.

| Smell (primitive obsession) | Replacement |
|---|---|
| `string $email` validated repeatedly | `EmailAddress` value object |
| `int $percentage` (0–100 assumed) | `Percentage` value object (validated once) |
| `?DateTime $start, ?DateTime $end` (order unchecked) | `DateRange` enforcing `start ≤ end` |
| `string $status` (typo-prone) | `enum Status` |
| `array $money = ['amount'=>…, 'currency'=>…]` | `Money` value object |

**Rule.** A public method must not accept a primitive whose validity it then re-checks if a value object could carry that guarantee. Validate at the boundary, construct the type, trust it thereafter. Reduces the surface for A05:2025 (Injection) and A10:2025 (mishandled edges). Invariants stated this way are verified by property-based tests (§19.3).

## 7. Aggregates & Consistency Boundaries  *(resolves E-020)*

When invariants span multiple entities, cluster them into an **Aggregate** with a single **Aggregate Root** (Evans; Vernon).

- External code references the **root only**; members are reached through it.
- Always-true invariants are enforced **inside** the boundary, transactionally.
- One transaction modifies **one** aggregate; cross-aggregate consistency is **eventual**, via Domain Events.
- Keep aggregates **small** (Vernon): reference other aggregates by identity, not by object reference.

```php
final class ShoppingCart // Aggregate Root
{
    /** @var list<CartLine> internal members — never exposed by reference */
    private array $lines = [];

    public function addLine(ProductId $product, Quantity $qty): void
    {
        // invariant enforced inside the boundary
        if ($this->totalQuantity()->plus($qty)->exceeds(Quantity::max())) {
            throw new DomainException('Cart quantity limit exceeded.');
        }
        $this->lines[] = new CartLine($product, $qty);
    }

    /** Running total of all line quantities (internal invariant helper). */
    private function totalQuantity(): Quantity
    {
        return array_reduce(
            $this->lines,
            static fn (Quantity $sum, CartLine $line): Quantity => $sum->plus($line->quantity),
            Quantity::zero(),
        );
    }

    public Money $total {
        get => array_reduce(
            $this->lines,
            static fn (Money $sum, CartLine $line): Money => $sum->plus($line->subtotal),
            Money::zero(),
        );
    }
}
```

## 8. Error-Handling Model  *(resolves E-014, E-015, E-026, E-032, E-034)*

KaririCode does not pick a single error mechanism; it uses the **hybrid the ecosystem already runs on**: domain-specific *Result objects* for expected, must-handle outcomes, and a *structured exception hierarchy* for contract breaches and faults. The generic monadic `Result<T, E>` is optional (§8.6), not the default.

### 8.1 Failure Taxonomy — the tie-breaker

| Class | Example | Mechanism |
|---|---|---|
| **Validation / sanitization / transformation** (collect-all) | bad input on a DPO, form errors | **Domain Result object** — `Contract\Result\ValidationResult` etc. (gather *every* error) |
| **Decision that may legitimately not succeed** | authorization; a "find" that may be empty | **Result value object** (`AuthorizationResult` + `Decision`) or nullable; **fail closed** |
| **State-transition / invariant guard** (caller contract breach) | confirm a non-draft order; null where non-null required | **Throw a domain exception** (`Contract\Exception\*`), **fail fast**; pair with a `canX()` query (§8.5) |
| **Resource required but absent on `get`** | `repository->get($id)` misses | **Throw** `Contract\Exception\NotFound` (use `find()` for the nullable case) |
| **Infrastructure fault** | DB down, timeout, network | **Throw**; handle at the edge with retry / CircuitBreaker |

**The rule that removes the ambiguity:** if the caller *can and should* check a precondition first (a `canX()` exists), violating it is a **bug → throw**. If "failure" is a normal branch the caller must handle on every call (validation, authz, declined payment, optimistic-lock conflict), return a **domain Result object**.

### 8.2 Domain Result objects (the canonical mechanism)

These already live in `Contract\Result\*`. They collect a structured outcome instead of throwing, so callers handle it explicitly and a UI can surface *all* problems at once.

```php
namespace KaririCode\Contract\Result;

/** Structured validation outcome: collects ALL errors, never throws. */
interface ValidationResult
{
    public bool $isValid { get; }

    /** @return list<ValidationError> */
    public function getErrors(): array;

    public function addError(string $property, string $message, string $code): void;

    /** Merge another result's errors into this one (composite validation). */
    public function merge(ValidationResult $other): void;
}
```

A decision-style result is the same idea with a domain enum (as Authorization does):

```php
final readonly class AuthorizationResult
{
    private function __construct(
        public Decision $decision,            // pure enum: Granted | Denied | Abstain
        public string $policyName,
        public ?string $reason,
        public \DateTimeImmutable $evaluatedAt,
    ) {}

    public static function granted(string $policy, \DateTimeImmutable $at): self
    {
        return new self(Decision::Granted, $policy, null, $at);
    }

    public static function denied(string $policy, string $reason, \DateTimeImmutable $at): self
    {
        return new self(Decision::Denied, $policy, $reason, $at);
    }

    public bool $isGranted { get => $this->decision === Decision::Granted; }
}
```

**Rule.** Prefer a purpose-named result type (`ValidationResult`, `AuthorizationResult`, or a component-local `OperationResult`) over a generic container. Never use exceptions for these expected outcomes; never swallow an exception into a permissive value.

### 8.3 Fail Closed — the security corollary

```php
public function authorize(Identity $identity, Action $action): AuthorizationResult
{
    try {
        return $this->policy->evaluate($identity, $action);
    } catch (\Throwable $e) {
        $this->observer->securityEvent('authz_evaluation_error', $e);                       // A09:2025
        return AuthorizationResult::denied('fail-closed', 'evaluation_error', $this->clock->now()); // A10:2025
    }
}
```

**Rule.** Every `catch` around a security-relevant decision resolves to the *safe* state (deny / reject / abort) and emits a security event. A `catch` that continues as if successful is a defect (conformance test, §29.2). An `Abstain` decision is **not** a grant — only an explicit `Granted` permits.

### 8.4 Exception hierarchy & the PSR boundary  *(resolves E-026)*

Exceptions cover breaches and faults via the existing `Contract\Exception\*` contracts: `ExceptionInterface` (base) plus `Validation`, `NotFound`, `ContainerFailure`, `Configuration`, `Protocol`, and `Runtime`. Each component allocates a numeric code sub-range (e.g., Authorization 7300–7499) documented in its ADR/SPEC.

PSR interfaces (PSR-6/16 cache, PSR-11 container, PSR-18 HTTP) throw by contract. KaririCode honors them and converts at the **edge**:

- An **adapter** lets infra exceptions propagate, or catches and **maps them to a domain Result or domain exception** when that is the meaningful outcome (a missing cache key → a `find()` miss, not a crash).
- **Domain and application services** expose domain Result objects or throw domain exceptions; they never leak PSR/transport exception types upward.
- **Unrecoverable faults** (bugs, infra) propagate to the runtime/edge (error handler §23.6; CircuitBreaker), which renders a safe message + correlation ID (A10:2025).

### 8.5 State-transition guards — the `canX()` companion  *(resolves E-034)*

A guarded transition pairs a **command that throws on breach** with a **query that lets the caller avoid the breach** — Command–Query Separation (§16.2) applied to error strategy.

```php
final class Order
{
    public private(set) OrderStatus $status = OrderStatus::Draft;

    public function canConfirm(): bool
    {
        return $this->status === OrderStatus::Draft;
    }

    public function confirm(): void
    {
        // Breach of a checkable precondition = caller bug → fail fast.
        if (!$this->canConfirm()) {
            throw new InvalidOrderState('Only draft orders can be confirmed.');
        }
        $this->status = OrderStatus::Confirmed;
    }
}
```

Callers that cannot guarantee the precondition check `canConfirm()` first; callers that already know the state call `confirm()` directly. The exception is the safety net, not the control-flow path.

### 8.6 Optional: a functional `Result` combinator (not the default)

For P2 pipeline composition (§3) a small `Result<T, E>` with `map`/`flatMap`/`match` may be used as a **convenience** to chain steps on the success track and short-circuit the failure track. It is **optional**, lives in `Contract\Result`, and never replaces §8.2/§8.4 where a domain Result object or a thrown domain exception reads more clearly. Because PHP has no variance control, its generics are best-effort: annotate the templates as invariant and accept a localized `@phpstan-ignore` on the pass-through returns (`Success::mapError`; `Failure::map`/`flatMap`/`unwrapOr`).

## 9. Serialization & Reconstitution Policy  *(resolves E-001, E-033)*

Both directions of the persistence/transport boundary obey one principle: **domain objects neither serialize nor rebuild themselves.** The infrastructure layer owns the conversion.

### 9.1 Serialization (out)
State is exposed via `public readonly` properties; native `json_encode()` handles them. Custom shaping lives in a presentation/infrastructure adapter, never on the domain object.

```php
namespace KaririCode\Contract;
/** Marker. Safe for json_encode() via public readonly properties. No methods. */
interface SerializableData {}
```

```php
// Presentation layer — NOT on the domain object
final readonly class UserApiTransformer
{
    public function transform(User $user): array
    {
        return ['id' => $user->id->value, 'name' => $user->name, 'email' => $user->email->address];
    }
}
```

### 9.2 Reconstitution (in)  *(the ORM's existing Data Mapper / Hydrator)*

Validating constructors and `private(set)` make domain objects safe to *create* but hard to *rebuild* from a row — by design. Reconstitution is therefore the job of a **Data Mapper** (Fowler, *PoEAA*) with a `Hydrator`, exactly as the ORM already implements (`ReflectionHydrator`, `ReadonlyHydrator`):

- The hydrator builds the instance with **`newInstanceWithoutConstructor()`** and assigns properties by reflection (cached `ReflectionClass` + bound closures for speed) — **bypassing the validating constructor**.
- Reconstitution **does not re-validate.** A row was validated on the way in; re-running constructor invariants on read is wasteful and would wrongly reject legacy data. (Integrity of stored data is an A08 concern handled at write time and by signing, not by re-validation on read.)
- Types are resolved from the **PHP type hint** via the `TypeRegistry` (not from the column name); embedded value objects map by column prefix.
- Domain objects expose **no `fromArray()`** and no setters; the only reconstitution surface is the hydrator in the persistence layer.

```php
// Persistence layer — reconstitutes WITHOUT invoking the validating constructor
$ref = $this->reflectionFor($class);
$entity = $ref->newInstanceWithoutConstructor();
foreach ($metadata->fields as $field) {
    $prop = $ref->getProperty($field->propertyName);
    $prop->setValue($entity, $this->types->get($this->resolvePropertyType($prop))->toPHP($row[$field->column]));
}
```

### 9.3 Repository lookup contract  *(RECOMMENDED convention — E-036)*
Two distinct intents deserve two distinct methods: `find()` returns the entity **or `null`** (the empty case is expected — §8.1); `get()` returns the entity or **throws `NotFound`** (absence is a breach the caller asserted against). Pick `find` when emptiness is normal, `get` when it is not.

> **Status.** This is a *clarifying convention*, not yet uniform in the ecosystem: today `find()` is used both ways (nullable in `Repository`/CQRS read models, but throwing `NotFound` in some examples), and there is no consistent `get()`. The split removes that ambiguity. **Migration:** rename any `find()` that throws to `get()`; keep `find()` strictly nullable. New components MUST follow the split; existing ones migrate on next touch.

## 10. Enum Policy  *(resolves E-003)*

Pure enums are the default (identity = name). Backed enums are permitted only when the value crosses an **external boundary**.

| Type | When | Example |
|---|---|---|
| Pure (default) | Internal domain logic | `enum OrderStatus { case Draft; case Confirmed; }` |
| Backed `string` | DB column, API field, config, DDL | `enum ChannelType: string { case Email = 'email'; }` |
| Backed `int` | Numeric wire/protocol code | `enum Priority: int { case Low = 1; case High = 10; }` |

**Heuristic.** Persisted, transmitted, or configured → backed. PHP-internal only → pure.

## 11. Property Hooks  *(resolves E-002, E-007)*

**Allowed:** `get` for computed derivations and pure format transforms; `set` (Entities only) for validation/normalization on assignment.
**Prohibited:** `set` on `readonly` (compile error); lazy initialization; I/O; logging/metrics; business logic.

> **Caution.** A normalizing `set` hook makes the stored value differ from the assigned value — acceptable only when documented (principle of least astonishment). When in doubt, validate-and-reject rather than silently transform.

## 12. Concurrency & State Safety  *(NEW, resolves E-029)*

Immutability (P1) removes most data races, but **L2** runtimes reuse the PHP process across requests and coroutines, turning any mutable shared state into a cross-request leak — simultaneously an access-control failure (A01) and an integrity failure (A09). These rules make one codebase safe on both L1 and L2.

- **No mutable `static`/global state.** `static` properties and globals must be immutable (constants) or absent. Mutable state lives in request/coroutine-scoped objects resolved from the container. *(Conformance test forbids writable `static` properties outside explicitly coroutine-safe caches.)*
- **No shared mutable service state.** Singletons must be stateless or hold only immutable configuration. Per-request data is passed as arguments or carried in a request-scoped context — never stored on a shared singleton.
- **Coroutine-local context.** Under coroutine schedulers, request context (tenant, trace ID, auth principal) lives in coroutine-local storage, behind a `ContextStorage` abstraction in `Contract` (so the domain stays runtime-agnostic). Tenancy and Observability use it under L2.
- **Connection-pool confinement.** DB/Redis connections are borrowed per coroutine and returned promptly; a connection is **never** shared across concurrent coroutines, and a transaction is confined to a single borrowed connection.
- **L1 equivalence.** On PHP-FPM the process dies per request, so these hazards are latent; code obeying the rules runs unchanged on both runtimes — the point of writing them once.

---

---

*KaririCode Specification **V4.3.2** — ARFA 1.3. Module: Part II — Type System & Domain Modeling. Part of the KaririCode Specification V4.3.2; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63. Formatting: PER Coding Style.*
