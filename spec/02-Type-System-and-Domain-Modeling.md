# KaririCode Specification V4.10.0 — Part II — Type System & Domain Modeling

> **KaririCode Specification V4.10.0 · ARFA 1.3** — §5–§12: Type Taxonomy, Illegal States, Aggregates, Error Handling, Serialization & Reconstitution, Enums, Property Hooks, Concurrency & State Safety. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 5. Type Taxonomy

Three mutually exclusive categories, each mapped to its canonical lineage. Resolves E-008, E-013, E-025.

### 5.1 DPO — Data Preparation Object  *(canonical: Command / Input Model / Parameter Object)*

An immutable, self-validating **input model** used to carry already-prepared data across a boundary. Its lineage is the **Command** (CQRS), **Input/Form Model**, and **Parameter Object** — *not* Fowler's serialization-oriented DTO; the DPO deliberately adds validation and immutability and is not built to be a generic wire format. Preparation (Sanitize → Validate → Transform) happens via attributes *before* construction. Zero behavior.

```php
namespace Example\Registration;

use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Validator\Attribute\Validate;

final readonly class CreateUserInput
{
    public function __construct(
        #[Sanitize('trim')]
        #[Validate('required', 'email')]
        public string $email,
        #[Sanitize('trim')]
        #[Validate('required', ['length', ['min' => 1, 'max' => 100]])]
        public string $name,
    ) {}
}
```

**Rules.** No methods except `__construct`. No `toArray()`/`fromArray()`/`jsonSerialize()` (§9). **No property hooks:** a `readonly class` makes every property readonly, and PHP rejects hooks on readonly properties (§11, E-040). A DPO carries data; derivations belong to its consumer.

### 5.2 Value Object  *(canonical: Evans/Fowler Value Object)*

Immutable; **identity by value**; equality by attribute. Validation in a private constructor; named constructors allowed (E-004). The primary tool for *making illegal states unrepresentable* (§6).

```php
final readonly class EmailAddress
{
    private function __construct(public string $address)
    {
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            // The class states the rule; the address, PII, stays out of the text (§8.4, §23.7).
            throw InvalidEmailAddressException::notAnAddress();
        }
    }

    public static function from(string $address): self
    {
        return new self($address);
    }

    // Derived value as a query method: a readonly class cannot declare hooks (§11).
    public function domain(): string
    {
        $at = strrpos($this->address, '@');

        return $at === false ? '' : substr($this->address, $at + 1);
    }

    public function equals(self $other): bool
    {
        return $this->address === $other->address;
    }
}
```

This is the ecosystem's own idiom: `kariricode/authorization` exposes `AuthorizationResult::isGranted()` the same way (§8.2).

**Withers (E-084).** A wither (`withStatus()`, §16.2) builds the changed copy through the constructor, which validates it again. On a value object of many properties that costs 11 to 15 times a setter; on PHP 8.5, `clone()` with the new values costs 0.43 to 0.54 of such a wither (proof checklist B22). A component whose PHP floor is 8.5 writes the wither of a wide value object with `clone()` and the changed values, and validates only what changed; on PHP 8.4 the constructor stays.

**Alternative form: property-style derivations.** When a derived value must read as a property, drop `readonly` from the *class* and declare every backed property `readonly` instead; the derivation becomes a get-only virtual hook. Immutability then rests on each property rather than on the class, so the conformance suite checks that every non-virtual property of such a VO is `readonly` (§29.2). Both forms compile and stay immutable on PHP 8.4 and 8.5.

```php
final class EmailAddress
{
    private function __construct(public readonly string $address)
    {
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw InvalidEmailAddressException::notAnAddress();
        }
    }

    public static function from(string $address): self
    {
        return new self($address);
    }

    // Virtual and get-only: writing it throws Error, like writing a readonly property.
    public string $domain {
        get => substr($this->address, (int) strrpos($this->address, '@') + 1);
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
            throw OrderNotConfirmableException::notDraft();
        }
        $this->status = OrderStatus::Confirmed;
    }
}
```

### 5.4 Decision Matrix

| Characteristic | DPO | Value Object | Entity |
| --- | --- | --- | --- |
| Canonical term | Command / Input Model | Value Object | Entity |
| PHP keyword | `final readonly class` | `final readonly class` (default); `final class` with every backed property `readonly` (alternative, §5.2) | `final class` |
| Mutability | Immutable | Immutable | Controlled mutation |
| Identity | None (transient) | By value | By ID |
| Behavior | None | Derived only: query methods, or get-only virtual hooks in the alternative form | Rich domain logic |
| Property hooks | **Prohibited** (compile error on readonly, §11) | **Prohibited** in the default form; get-only virtual hooks in the alternative form | `get` for derivations; `set` for validation on assign |
| Named constructors | No | Yes (`::from`, `::of`) | No (use factories/DI) |
| Serialization methods | **Prohibited** | **Prohibited** | **Prohibited** |

## 6. Make Illegal States Unrepresentable

The highest-leverage type rule. Where a primitive can hold invalid data, introduce a type that cannot.

| Smell (primitive obsession) | Replacement |
| --- | --- |
| `string $email` validated repeatedly | `EmailAddress` value object |
| `int $percentage` (0–100 assumed) | `Percentage` value object (validated once) |
| `?DateTime $start, ?DateTime $end` (order unchecked) | `DateRange` enforcing `start ≤ end` |
| `string $status` (typo-prone) | `enum Status` |
| `array $money = ['amount'=>…, 'currency'=>…]` | `Money` value object |

**Rule.** A public method must not accept a primitive whose validity it then re-checks if a value object could carry that guarantee. Validate at the boundary, construct the type, trust it thereafter. Reduces the surface for A05:2025 (Injection) and A10:2025 (mishandled edges). Invariants stated this way are verified by property-based tests (§19.3).

**What it costs (E-086).** Measured, the value object that carries a validated address costs 9 to 10% more instructions than the string, about 140 ns per value, against about 1 µs for the validation both designs need (proof checklist B24).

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
            throw CartLimitExceededException::totalQuantity();
        }
        $this->lines[] = new CartLine($product, $qty);
    }

    /** Running total of all line quantities (internal invariant helper). */
    private function totalQuantity(): Quantity
    {
        return array_reduce(
            $this->lines,
            static fn(Quantity $sum, CartLine $line): Quantity => $sum->plus($line->quantity),
            Quantity::zero(),
        );
    }

    public Money $total {
        get => array_reduce(
            $this->lines,
            static fn(Money $sum, CartLine $line): Money => $sum->plus($line->subtotal),
            Money::zero(),
        );
    }
}
```

## 8. Error-Handling Model  *(resolves E-014, E-015, E-026, E-032, E-034)*

KaririCode does not pick a single error mechanism; it uses the **hybrid the ecosystem already runs on**: domain-specific *Result objects* for expected, must-handle outcomes, and a *structured exception hierarchy* for contract breaches and faults. The generic monadic `Result<T, E>` is optional (§8.6), not the default.

### 8.1 Failure Taxonomy — the tie-breaker

| Class | Example | Mechanism |
| --- | --- | --- |
| **Validation / sanitization / transformation** (collect-all) | bad input on a DPO, form errors | **Domain Result object** — `Contract\Result\ValidationResult` etc. (gather *every* error) |
| **Decision that may legitimately not succeed** | authorization; a "find" that may be empty | **Result value object** (`AuthorizationResult` + `Decision`) or nullable; **fail closed** |
| **State-transition / invariant guard** (caller contract breach) | confirm a non-draft order; null where non-null required | **Throw a domain exception** (`Contract\Exception\*`), **fail fast**; pair with a `canX()` query (§8.5) |
| **Resource required but absent on `get`** | `repository->get($id)` misses | **Throw** `Contract\Exception\NotFound` (use `find()` for the nullable case) |
| **Infrastructure fault** | DB down, timeout, network | **Throw**; handle at the edge with retry / CircuitBreaker |

**The rule that removes the ambiguity:** if the caller *can and should* check a precondition first (a `canX()` exists), violating it is a **bug → throw**. If "failure" is a normal branch the caller must handle on every call (validation, authz, declined payment, optimistic-lock conflict), return a **domain Result object**.

**The cost agrees (E-085).** A thrown failure costs about 1 to 5 µs, and more as the stack deepens, because PHP records the trace of every frame when it creates an exception: caught 10 frames up it costs 2.58 times a returned Result with OPcache and 3.47 times under the JIT, and its extra cost grows fourfold from 10 to 50 frames (proof checklist B23). An expected outcome returned as a Result is also the cheaper path. Production sets `zend.exception_ignore_args=On`, as PHP's `php.ini-production` does: it keeps arguments out of traces and lowers the cost at 50 frames by 30 to 38%.

### 8.2 Domain Result objects (the canonical mechanism)

These live in `Contract\Result\*` and in the components that produce them. They collect a structured outcome instead of throwing, so callers handle it explicitly and a UI can surface *all* problems at once.

```php
namespace KaririCode\Contract\Result;

/**
 * Collecting Parameter (Beck): gathers ALL errors during one validation pass
 * and never throws. Request-scoped (§12); read-only once returned.
 */
interface ValidationResult
{
    public bool $isValid { get; }

    /** @var list<ValidationError> */
    public array $errors { get; }

    public function addError(string $property, string $message, string $code): void;

    /** Merge another result's errors into this one (composite validation). */
    public function merge(ValidationResult $other): void;
}
```

An implementation satisfies both interface properties with PHP 8.4 features: asymmetric visibility for the stored list, a get-only virtual hook for the derived flag.

```php
namespace KaririCode\Validator\Result;

use KaririCode\Contract\Result\ValidationError;
use KaririCode\Contract\Result\ValidationResult;

final class ValidationReport implements ValidationResult
{
    /** @var list<ValidationError> */
    public private(set) array $errors = [];

    public bool $isValid {
        get => $this->errors === [];
    }

    public function addError(string $property, string $message, string $code): void
    {
        $this->errors[] = new ValidationError($property, $message, $code);
    }

    public function merge(ValidationResult $other): void
    {
        array_push($this->errors, ...$other->errors);
    }
}
```

**Why a mutable result does not break P1.** A `ValidationResult` is a **Collecting Parameter** (Beck, 1997): a transient accumulator that lives for one validation pass. It mutates only while collecting, is request-scoped (never held by a shared service, §12), and is read-only once returned. It is not a Value Object, so P1's value immutability does not apply to it. Its data is exposed through interface properties, not `getX()` accessors (§18).

> **Ecosystem status (E-042).** `kariricode/validator`'s `ValidationResult` currently exposes `isValid()` and `getErrors()` as methods. Migration without a break: add the `$isValid`/`$errors` properties now (a PHP class may declare a property and a method with the same name), mark the methods `@deprecated`, and remove them on the next major.

A decision-style result is the same idea with a domain enum. `kariricode/authorization` ships it as a `final readonly class` whose derived answers are **query methods**, not hooks:

```php
final readonly class AuthorizationResult
{
    private function __construct(
        public Decision $decision,            // pure enum: Granted | Denied | Abstain
        public string $reason,                // audit only: never rendered to the requester
        public \DateTimeImmutable $evaluatedAt,
        public ?string $policyName = null,
    ) {}

    public static function granted(
        string $reason,
        \DateTimeImmutable $at,
        ?string $policyName = null,
    ): self {
        return new self(Decision::Granted, $reason, $at, $policyName);
    }

    public static function denied(
        string $reason,
        \DateTimeImmutable $at,
        ?string $policyName = null,
    ): self {
        return new self(Decision::Denied, $reason, $at, $policyName);
    }

    public function isGranted(): bool
    {
        return $this->decision === Decision::Granted;
    }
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
        $this->observer->securityEvent('authz_evaluation_error', $e); // A09:2025

        // A10:2025: resolve to the safe state; never fail open.
        return AuthorizationResult::denied(
            'evaluation_error',
            $this->clock->now(),
            policyName: 'fail-closed',
        );
    }
}
```

**Rule.** Every `catch` around a security-relevant decision resolves to the *safe* state (deny / reject / abort) and emits a security event. A `catch` that continues as if successful is a defect (conformance test, §29.2). An `Abstain` decision is **not** a grant — only an explicit `Granted` permits.

### 8.4 Exception hierarchy & the PSR boundary  *(resolves E-026, E-073 … E-076)*

Exceptions cover breaches and faults via the existing `Contract\Exception\*` contracts: `ExceptionInterface` (base) and eight families, `Validation`, `NotFound`, `Protocol`, `Unauthenticated`, `PermissionDenied`, `Configuration`, `ContainerFailure` and `Runtime`, with three subfamilies of `Runtime`: `Conflict`, `ResourceExhausted` and `DeadlineExceeded` (ADR-001; `kariricode/contract` 2.14). Each component allocates a numeric code sub-range (e.g., Authorization 7300–7499) documented in its ADR/SPEC.

**The family says who must act (E-075, E-076).** A family is not a label of the error: it is the answer every protocol edge gives (ADR-001, ADR-002). Seven of them are faults of the request's caller (`Category::isClientFault()` in `kariricode/exception`), which an edge answers with a 4xx, showing the message of a `Validation`, `Protocol` or `NotFound`; the others are faults of the server, answered with a generic message and a correlation ID. The family therefore follows who can fix the failure:

| Who can fix it | Family |
| --- | --- |
| The request's caller, by changing its input, its credentials or its timing | the client fault that says how: `Validation`, `Protocol`, `NotFound`, `Unauthenticated`, `PermissionDenied`, `Conflict`, `ResourceExhausted` |
| Time, or the dependency's operator: a dependency (a store, a broker, a server the component calls) failed, and a later call may succeed | `Runtime`, or `DeadlineExceeded` when a time budget ran out |
| The component's operator or developer: only a change of configuration or of code fixes it | `Configuration` |

- **A dependency's answer is never the caller's fault.** A component raises no client fault for what a dependency answered, whatever the dependency calls it: malformed data from a server is `Runtime` (`Protocol` is malformed data the request itself sent), a server's refusal of the component's own credentials or permissions is `Configuration`, and capacity the server lacks is `Runtime` (`ResourceExhausted` is a quota of the request's caller).
- **Misuse is `Configuration`.** A call that breaks a component's API, such as an argument the calling code got wrong or an operation the component's own state forbids, is a defect of the calling code that only a change of that code fixes: `Configuration`, as the ecosystem's misuse exceptions are. A family of its own is an open decision (proof checklist F17). A domain guard is different: confirming an order that is no longer a draft (§8.5) is a breach the request's caller can correct, so it takes that caller's client fault.

**One final class per failure (E-073, E-074).** Each failure a component raises is a `final` class on the base of its family, the bases of `kariricode/exception` (its SPEC-001, section 4) or an SPL exception that implements the family:

- **Only its named constructors build it.** The constructor is private and fixes the code. Each public static named constructor is one rule the failure breaks, and its text states that rule; no named constructor takes the text, or a part of it, from its caller (`$reason`, `$rule`, `$detail`), or the caller would write the message, the class would stop stating its rules, and rejected values would reach the text (E-047).
- **Its data is typed.** What a handler needs (an offset, a limit, an identifier) is a typed `readonly` property set when the named constructor builds the exception, never an array of context or a value parsed back out of the message.
- **It is built where it is thrown.** `throw OrderNotConfirmableException::notDraft();` stands at the line that found the fault. PHP records the line where an exception object is created, so a method outside the exception's hierarchy that builds one, a `fail()` or `malformed()` helper, reports its own line for every failure it builds and hides at the throw site which failure it is; `kariricode/exception` reports the line that called the named constructor. Context that several throw sites share comes from a query of the thrower (`$this->position()`). An adapter that maps a caught exception at the PSR boundary below is not such a helper: it chains the caught exception as the previous one.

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
            throw OrderNotConfirmableException::notDraft();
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

### 9.2 Reconstitution (in)  *(the ORM's Data Mapper / Hydrator; corrected by E-041)*

Validating constructors, `private(set)` and `set` hooks make domain objects safe to *create* but hard to *rebuild* from a row, by design. Reconstitution is therefore the job of a **Data Mapper** (Fowler, *PoEAA*) with a `Hydrator`, as the ORM implements (`ReflectionHydrator`, `ReadonlyHydrator`):

- The hydrator builds the instance with **`newInstanceWithoutConstructor()`**, bypassing the validating constructor, and caches `ReflectionClass`/`ReflectionProperty` per class.
- It writes backed properties with **`ReflectionProperty::setRawValue()`** (PHP 8.4+). `setValue()` and scope-bound closures both run `set` hooks, which would re-validate every row and reject legacy data; `setRawValue()` does not. The bound-closure fast path is valid only for properties without a `set` hook.
- It **skips virtual properties** (`ReflectionProperty::isVirtual()`): they have no backing store, and writing one throws `Error`.
- A `readonly` property initializes **once**; re-initializing it through Reflection throws `Error`. A *refresh* therefore hydrates a **new instance** instead of mutating the old one.
- Reconstitution **does not re-validate.** A row was validated on the way in; re-running invariants on read is wasteful and would wrongly reject legacy data. (Integrity of stored data is an A08 concern handled at write time and by signing, not by re-validation on read.)
- Types are resolved from the **PHP type hint** via the `TypeRegistry` (not from the column name); embedded value objects map by column prefix.
- Domain objects expose **no `fromArray()`** and no setters; the only reconstitution surface is the hydrator in the persistence layer.

```php
// Persistence layer: no validating constructor, no set hooks, no re-validation.
$ref = $this->reflectionFor($class);                 // cached per class
$entity = $ref->newInstanceWithoutConstructor();

foreach ($metadata->fields as $field) {
    $prop = $ref->getProperty($field->propertyName);
    if ($prop->isVirtual()) {
        continue;                                    // computed: nothing stored to restore
    }

    $type = $this->resolvePropertyType($prop);
    $prop->setRawValue($entity, $this->types->get($type)->toPHP($row[$field->column]));
}
```

Every rule above is exercised on PHP 8.4 and 8.5 in `08-Proof-Checklist.md`.

### 9.3 Repository lookup contract  *(RECOMMENDED convention — E-036)*

Two distinct intents deserve two distinct methods: `find()` returns the entity **or `null`** (the empty case is expected — §8.1); `get()` returns the entity or **throws `NotFound`** (absence is a breach the caller asserted against). Pick `find` when emptiness is normal, `get` when it is not.

> **Status.** This is a *clarifying convention*, not yet uniform in the ecosystem: today `find()` is used both ways (nullable in `Repository`/CQRS read models, but throwing `NotFound` in some examples), and there is no consistent `get()`. The split removes that ambiguity. **Migration:** rename any `find()` that throws to `get()`; keep `find()` strictly nullable. New components MUST follow the split; existing ones migrate on next touch.

## 10. Enum Policy  *(resolves E-003)*

Pure enums are the default (identity = name). Backed enums are permitted only when the value crosses an **external boundary**.

| Type | When | Example |
| --- | --- | --- |
| Pure (default) | Internal domain logic | `enum OrderStatus { case Draft; case Confirmed; }` |
| Backed `string` | DB column, API field, config, DDL | `enum ChannelType: string { case Email = 'email'; }` |
| Backed `int` | Numeric wire/protocol code | `enum Priority: int { case Low = 1; case High = 10; }` |

**Heuristic.** Persisted, transmitted, or configured → backed. PHP-internal only → pure.

## 11. Property Hooks  *(resolves E-002, E-007, E-040)*

**Allowed:** `get` for computed derivations and pure format transforms; `set` (Entities only) for validation/normalization on assignment. Hooks live only on **non-readonly** properties: Entities, Aggregates, Collecting Parameters (§8.2) and the alternative VO form (§5.2).

**Prohibited:** any hook on a `readonly` property. A `readonly class` makes every property readonly, so it cannot declare hooks at all: PHP 8.4 and 8.5 refuse to compile it (*"Hooked properties cannot be readonly"*), and the RFC that proposed relaxing this was declined. Also prohibited: lazy initialization; I/O; logging/metrics; business logic.

> **Caution.** A normalizing `set` hook makes the stored value differ from the assigned value, which is acceptable only when documented (principle of least astonishment). When in doubt, validate-and-reject rather than silently transform.

**Reconstitution.** A `set` hook runs on every write made outside the hook itself, including `ReflectionProperty::setValue()` and scope-bound closures. Hydrators therefore write with `setRawValue()` (§9.2).

## 12. Concurrency & State Safety  *(NEW, resolves E-029)*

Immutability (P1) removes most data races, but long-lived runtimes (coroutines at level 2, worker processes at level 3, §4) reuse the PHP process across requests and coroutines, turning any mutable shared state into a cross-request leak — simultaneously an access-control failure (A01) and an integrity failure (A09). These rules make one codebase safe at every level.

- **No mutable `static`/global state.** `static` properties and globals must be immutable (constants) or absent. Mutable state lives in request/coroutine-scoped objects resolved from the container. *(Conformance test forbids writable `static` properties outside explicitly coroutine-safe caches.)*
- **No shared mutable service state.** Singletons must be stateless or hold only immutable configuration. Per-request data is passed as arguments or carried in a request-scoped context — never stored on a shared singleton.
- **Coroutine-local context.** Under coroutine schedulers, request context (tenant, trace ID, auth principal) lives in coroutine-local storage, behind a `ContextStorage` abstraction in `Contract` (so the domain stays runtime-agnostic). Tenancy and Observability use it at levels 2 and 3.
- **Connection-pool confinement.** DB/Redis connections are borrowed per coroutine and returned promptly; a connection is **never** shared across concurrent coroutines, and a transaction is confined to a single borrowed connection.
- **Level 1 equivalence.** On PHP-FPM the process dies per request, so these hazards are latent; code obeying the rules runs unchanged on both runtimes — the point of writing them once.

---

---

*KaririCode Specification **V4.10.0** — ARFA 1.3. Module: Part II — Type System & Domain Modeling. Part of the KaririCode Specification V4.10.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
