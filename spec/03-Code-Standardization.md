# KaririCode Specification V4.3.3 — Part III — Code Standardization

> **KaririCode Specification V4.3.3 · ARFA 1.3** — §13–§19: Complexity Budgets, Method Design, Connascence, Naming, Documentation, Antipatterns, Testing. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 13. Complexity Budgets  *(resolves E-017)*

Enforced by static analysis in the quality gate (§29). Ceilings, not targets; lower is better.

| Metric | Budget | Source |
| --- | --- | --- |
| Cyclomatic complexity / method | ≤ 10 | McCabe (1976) |
| Cognitive complexity / method | ≤ 15 | Campbell/SonarSource (2018) |
| Nesting depth | ≤ 3 | — |
| Parameters / method | ≤ 4 (else Parameter Object) | Martin |
| Public methods / class | ≤ 10 (soft; judge by responsibility) | Ousterhout |
| Return points | Prefer few; guard clauses welcome | — |

**Why both metrics?** Cyclomatic counts independent paths (test-effort proxy); cognitive weights nesting and flow breaks (readability proxy). A flat 12-arm `match` is high-cyclomatic but low-cognitive — acceptable. Deep nesting is high-cognitive — not.

## 14. Method & Module Design — Martin × Ousterhout Synthesis  *(resolves E-018)*

- **Decompose for clarity, never to hit a line count.** Extract when a method earns a meaningful name or removes duplication — not because a body exceeds *N* lines (Ousterhout on "shallow methods" and "classitis").
- **Prefer deep modules:** a small interface hiding substantial, cohesive implementation. A 120-line method with one responsibility and a clear contract can beat six 20-line fragments only meaningful when read together.
- **Guard clauses over nested conditionals.** Return early on precondition failure; keep the happy path un-indented.
- **One level of abstraction per method** (Martin) — don't mix orchestration with low-level string fiddling.

**When to split (any one suffices):** more than one reason to change (SRP); a section needs a comment to be understood (extract it, name it the comment); a branch exceeds ~10 lines; a complexity budget is exceeded.

**Naming the extract:** the *why*, not the *what* — `calculateLateFee()`, not `processStep2()`.

## 15. Connascence — the Coupling Metric  *(resolves E-016)*

Coupling is measured, not hand-waved (Page-Jones). Two elements are *connascent* if changing one forces changing the other. Strength increases down each list.

**Static (in source):** 1. Name · 2. Type · 3. Meaning (*magic `0=inactive`* → enum) · 4. Position (*arg order* → named args / Parameter Object) · 5. Algorithm (*shared algorithm both sides must match*).

**Dynamic (runtime, stronger/worse):** 6. Execution (call order) · 7. Timing · 8. Value (*several values must change together* → enforce in one Aggregate, §7) · 9. Identity (*same instance required*).

**Two rules.**

- **Degree:** when refactoring, move toward weaker connascence (up the list).
- **Locality:** stronger connascence is tolerable only when elements are close (same method > class > package > across packages). Across a component's **public API, only Name and Type are permitted**.

## 16. Naming Conventions

### 16.1 Boolean prefixes

| Prefix | Semantics | Example |
| --- | --- | --- |
| `is` | current state/identity | `isActive()`, `isTerminal()` |
| `has` | possession | `hasPermission()` |
| `can` | capability | `canRetry()` |
| `should` | conditional decision | `shouldRetain()` |
| `was` | past state | `wasAcknowledged()` |
| `needs` | requirement | `needsAuthentication()` |

### 16.2 Methods — and Command–Query Separation (Meyer)

A method either **does** (command, returns `void`/`Result`) or **answers** (query, returns a value, no side effects) — never both.

| Pattern | When | Example |
| --- | --- | --- |
| `verbNoun()` | command with target | `confirmOrder()` |
| `processVerb()` | pipeline step | `processTransition()` |
| `parseType()` | string → typed value | `parseChannelType()` |
| `toFormat()` | typed → external repr | `toDdl()` |
| `withProperty()` | immutable copy | `withStatus()` |

### 16.3 Classes

| Category | Pattern | Example |
| --- | --- | --- |
| Service | VerbNoun + scope | `ProviderResolver` |
| Repository | EntityRepository | `OrderRepository` |
| Value Object | DomainConcept | `EmailAddress`, `Money` |
| Event (past tense) | PastParticiple | `OrderConfirmed` |
| Command (imperative) | Verb | `DispatchEmail` |
| Exception | Problem + Exception | `ProviderUnavailableException` |
| Interface | capability, **no suffix** | `Cache`, `Dispatcher` |

> **Carve-out (E-035, E-043).** A *base/marker contract* that exists only to be extended or type-checked **may** carry the `Interface` suffix when no clean unsuffixed noun exists and the bare word collides with a language or core type. KaririCode's own `Contract\Exception\ExceptionInterface` is the sanctioned case: `Exception` is taken by PHP core, so the base contract keeps the suffix. This carve-out is narrow: it covers root contracts only, never ordinary capability interfaces (`Cache`, not `CacheInterface`). PHP-FIG's naming bylaw, which suffixes *every* interface, binds only code released by PHP-FIG: KaririCode diverges on purpose for its own interfaces, while the `Psr\*` interfaces it implements keep their names and are ignored by the naming check.
>
> **Open decision (E-043).** The ecosystem does not apply this rule uniformly: `kariricode/contract ^4.1` (Configurator ADR-007) introduced `EnvironmentResolverInterface`, `ValueProcessorInterface` and `ConfigProviderInterface` and deprecated their unsuffixed aliases, while component-local interfaces (`Loader`, `MergeStrategy`) stay unsuffixed. Until the author decides which convention governs `kariricode/contract`, the naming check *reports* suffixed `KaririCode\Contract\*` interfaces without failing; component-local interfaces are enforced.

## 17. Documentation Philosophy  *(resolves E-005, E-018)*

Scored by **content**, not length. Conformant when it satisfies five binary criteria:
**C1 Domain role** (business purpose, not "Represents a X") · **C2 Non-obvious preconditions** (thread-safety, ordering, nullability, units, ranges) · **C3 Side effects** (writes, events, outbound calls) · **C4 Usage example** (one per public class) · **C5 References** (ADR/SPEC/RFC/paper where relevant).

**What to comment (Ousterhout corrective).** Comments add what code cannot express: the *why*, the invariant, the rejected alternative, cross-cutting context. They must not restate code. Self-evident members are not documented; members with domain semantics are.

**Language.** English prose. Domain terms without an English equivalent are quoted: `"régua"`, `"CNPJ"`, `"carimbo do tempo"`.

## 18. Prohibited Antipatterns

Zero tolerance; validated by conformance tests (§29.2).

| Antipattern | Why | Correct alternative |
| --- | --- | --- |
| `toArray()` / `fromArray()` | breaks encapsulation, loses types | public readonly properties |
| `jsonSerialize()` | same as `toArray()` (E-001) | `SerializableData` + `json_encode()` |
| Zero-argument `getX()` accessors and `setX()` mutators over stored state | ceremony without value; setters reopen mutation | `public readonly`, `private(set)`, or an interface property `{ get; }`; derived values are named queries (`domain()`, `isGranted()`) |
| Property hook on a `readonly` property or inside a `readonly class` | compile error on PHP 8.4 and 8.5 (§11) | a query method, or the alternative VO form (§5.2) |
| `…Interface` suffix on capability interfaces | interfaces *are* contracts | `Cache`, not `CacheInterface` — **except** sanctioned base/root contracts (§16.3 carve-out, e.g. `ExceptionInterface`) |
| `Manager`/`Helper`/`Util` | vague names hide SRP violations | specific noun: `CachePool` |
| Separate `Factory` wrapping `new` | indirection without value | constructor / named constructor |
| Deep inheritance (> 2 levels) | fragile base class | composition + interfaces (GoF) |
| Anemic entity (data, no behavior) | logic leaks into services | put behavior with its data (Fowler) |
| Primitive obsession | illegal states representable | value objects (§6) |
| Magic numbers / string flags | Connascence of Meaning (§15) | typed constants / enums |
| Exceptions for **expected** outcomes (validation, authz, declined payment) | hides a normal branch the caller must handle | domain Result object (§8.2) — *not* for state-guard breaches/infra, which throw (§8.1) |
| `catch` that fails open | A10:2025 vulnerability | fail closed (§8.3) |
| Mutable `static`/global state | cross-request/coroutine leak under L2 (A01) | request/coroutine-scoped state via container (§12) |
| Hardcoded secrets | A03/A04:2025 | Dotenv / secret store (§23.5) |
| Arrays as domain return types | no type safety | value objects / DTOs |
| God object judged by lines alone | wrong metric | judge by responsibilities & interface (Ousterhout) |

## 19. Testing Standard  *(NEW, resolves E-028)*

Quality is verified, not asserted (E-006). Testing is itself specified.

### 19.1 Test layers (the `tests/` tree)

- **Unit** — one class in isolation; doubles only at architectural seams (interfaces). Pure value objects/entities use no doubles.
- **Integration** — a component against real adapters (real DB in a container, real filesystem); verifies wiring, SQL, serialization.
- **Conformance** — automated enforcement of this specification (§29.2): antipatterns, naming, complexity, fail-closed, connascence, mutable-static prohibition.

### 19.2 Doubles policy

Prefer real objects. Use a double only to cross an I/O or non-deterministic boundary (clock, network, DB, randomness). Mock **interfaces, never concrete classes**; no partial mocks of the class under test. `Clock` and `RandomBytes` abstractions in `Contract` make time and randomness injectable, hence testable (these abstractions are listed in §31).

### 19.3 Property-based testing (pairs with §6)

Where a value object claims an invariant ("a `Percentage` is always 0–100"), assert it with property-based tests over generated inputs, not only examples. This directly validates *make illegal states unrepresentable*.

### 19.4 Mutation testing

Coverage measures lines executed, not assertions that matter. A mutation-testing gate (e.g., Infection) guards against vacuous tests. **Target ≥ 80% MSI** (mutation score indicator) on core domain code.

### 19.5 Coverage

Line/branch coverage is a **floor** (≥ 90% domain, ≥ 80% overall), never the goal; MSI and conformance carry the real weight.

### 19.6 Dev/test dependencies are exempt from the zero-dependency rule

The zero-dependency mandate (§20.4, §31) governs **runtime** code only. `require-dev` tooling — PHPUnit, PHPStan, Psalm, Infection, a property-testing library — is permitted and expected; it never ships in the runtime classmap.

### 19.7 Adoption phasing

New and modified code must meet §19.3–19.5 immediately. Legacy components get a defined grace window to reach the MSI target, tracked per component; the conformance and fail-closed suites (§29.2, §24) are **not** subject to grace and apply at once.

---

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Module: Part III — Code Standardization. Part of the KaririCode Specification V4.3.3; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
