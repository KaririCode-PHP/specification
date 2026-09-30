# KaririCode Specification V4.3.3 — Changelog & Errata

> **KaririCode Specification V4.3.3 · ARFA 1.3** — E-001 … E-047: every correction, with method and resolution. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

Errata E-001 … E-012 (resolved in V4.0) and E-013 … E-022 (resolved in V4.1) remain resolved and are carried forward. V4.2 added E-023 … E-031 from an adversarial self-review; V4.3 added E-032 … E-034, resolving the two open architectural decisions by grounding them in the actual ecosystem; V4.3.1 added E-035 … E-037, closing the three gaps the V4.3 proof-checklist found; V4.3.2 added E-038 … E-039, making the ARFA 1.3 errata binding; V4.3.3 adds E-040 … E-047, found by the first review that compiled every example with real PHP (8.4.23 and 8.5.8) and audited the repository with specialized tools.

> **Carried-forward summary.** E-001 jsonSerialize≡toArray (use `SerializableData` + native encode) · E-002 hooks+readonly compile error (taxonomy) · E-003 backed-enum ban too strict (external-boundary rule) · E-004 named-constructor ban too broad (allowed on VOs) · E-005 doc line-count metric (content criteria) · E-006 score inflation (automated gate) · E-007 hook misuse (computed/validation only) · E-008 DPO/VO/Entity confusion (matrix) · E-009 P2/P3 vs PHP-FPM (conformance levels) · E-010 version drift (single canonical) · E-011 history paradox (HistoryPolicy) · E-012 adaptive CPU (BudgetedAdaptiveContext) · E-013 "DPO" jargon · E-014 fail-fast unsafe for security · E-015 expected vs exceptional failures · E-016 vague coupling · E-017 no complexity budgets · E-018 Clean Code vs APoSD · E-019 zero-dep vs crypto · E-020 missing aggregates · E-021 stale observability pillars · E-022 no aesthetics standard.

## Errata E-023 onward (detailed)

### E-023 [CRITICAL] — Expression-bodied methods do not parse

V4.1 §5.2 wrote `public static function from(...): self => new self(...);` and a `=>` `equals()`. PHP has no expression-bodied methods; arrow syntax (`fn () =>`) is for anonymous functions only. Both lines are parse errors — shipped in a spec that mandates a green static-analysis gate.

**Resolution.** All named methods use block bodies (§5.2). Property hooks keep `get =>`, which is valid.

### E-024 [CRITICAL] — `Result` implementations were incomplete

V4.1 §8.2 declared a five-method `Result` interface but `Success`/`Failure` defined only `$isSuccess` and a constructor → fatal error ("contains abstract methods").

**Resolution.** §8.2 now shows complete, correct implementations of `map`, `mapError`, `flatMap`, `unwrapOr`, `match`.

### E-025 [HIGH] — "DPO" mis-anchored to Fowler's DTO

E-013 anchored DPO to the DTO, but Fowler's DTO is a behavior-light holder built for serialization across the wire. A validated, immutable *input* model is canonically a **Command** (CQRS), an **Input/Form Model**, or a **Parameter Object** — deliberately *unlike* the serialization DTO.

**Resolution.** §5.1 and the Literature Map re-anchor DPO to Command / Input Model / Parameter Object and state the deliberate divergence from the DTO.

### E-026 [HIGH] — `Result` × PSR exception boundary undefined

The spec mandates `Result` *and* PSR compliance, but PSR-6/16 (cache), PSR-11 (container), and PSR-18 (HTTP) throw by contract. V4.1 never said how the two coexist.

**Resolution.** §8.4 defines the boundary rule: adapters convert expected PSR/infra exceptions into `Failure`; the domain exposes `Result`; only bugs and unrecoverable faults propagate as exceptions.

### E-027 [MEDIUM] — `Result` generic arity inconsistent

§3 (P2) wrote `Result<State>` (one parameter) while §8.2 defined `Result<T, E>` (two). `map`/`flatMap` annotations also collapsed the success type to `mixed`.

**Resolution.** P2 now reads `Result<State, Error>`; `Result` methods carry proper per-method `@template` annotations (§8.2).

### E-028 [MEDIUM] — No testing standard

V4.1 demanded "100% green" without specifying *what* to test or how. For a premium-quality standard this is a gap, especially against the project's own large test history.

**Resolution.** Added §19: test layers, doubles policy, property-based testing (paired with §6), mutation testing, coverage floors, and the dev-dependency carve-out.

### E-029 [MEDIUM] — L2 concurrency & shared-state safety unspecified

ARFA L2 runs on persistent runtimes (Swoole, FrankenPHP workers, ReactPHP) where any mutable shared state leaks across requests/coroutines — a real access-control and integrity hazard. V4.1 was silent.

**Resolution.** Added §12: prohibition of mutable `static`/global state, coroutine-local context, connection-pool confinement, and L1↔L2 equivalence.

### E-030 [LOW] — Dev/test tooling appeared to violate the zero-dependency rule

The zero-dependency principle, read literally, forbids the PHPUnit / PHPStan / Infection tooling the quality gate requires.

**Resolution.** §19.6, §20.4, and §31 make explicit that the rule governs **runtime** code only; `require-dev` tooling is permitted and never ships in the runtime classmap.

### E-031 [LOW] — Stale references and an unsupported patent claim

(a) PSR-12 was cited as the formatting floor, but PHP-FIG's **PER Coding Style** (currently 3.0) extends and replaces PSR-12 for PHP 8+ features. (b) Connascence and "make illegal states unrepresentable" had imprecise dates. (c) The datestamp was stale. (d) The footer asserted "Patent Pending" on what the document's own Literature Map shows to be a synthesis of prior, published art.

**Resolution.** §25 cites PER Coding Style (successor to PSR-12); the Literature Map dates are corrected; the datestamp is May 2026; the patent line is removed from the specification. *(Any patent claim over the framework's own novel algorithms is a separate matter for qualified counsel; this spec makes no such claim.)*

### E-032 [HIGH] — Generic `Result<T, E>` over-imported; error strategy mismatched the ecosystem

V4.1/V4.2 mandated a Haskell-style monadic `Result<T, E>` (`map`/`flatMap`/`match`) as the universal failure mechanism. Reviewed against the actual codebase, this is foreign to KaririCode: the ecosystem uses **domain-specific Result value objects** (`Contract\Result\ValidationResult`, `SanitizationResult`, `TransformationResult`; Authorization's `AuthorizationResult` + `Decision` enum) plus a **structured exception hierarchy** (`Contract\Exception\*`: `Validation`, `NotFound`, `ContainerFailure`, `Configuration`, `Protocol`, `Runtime`). It does not bind monads.

**Resolution.** §8 is realigned to the ecosystem's settled **hybrid** (see §8.1). The generic monad is **demoted** to an optional functional combinator for P2 pipeline composition; it is not required and not the default. This also moots the generic-soundness caveat (E-027/R2-D) on the mandated path, since the canonical mechanisms are concrete domain types, not the monad.

### E-033 [HIGH] — Persistence / reconstitution path was unspecified

Prohibiting `fromArray()` and setters left "how does the ORM rebuild a validating value object or a `private(set)` entity from a row?" unanswered (R2-B).

**Resolution.** §9 now covers **both directions of the boundary**. Reconstitution follows the ORM's existing **Data Mapper** + `Hydrator` design (`ReflectionHydrator` / `ReadonlyHydrator`): rebuild via `newInstanceWithoutConstructor()` + reflection, **bypassing the validating constructor and without re-validating** (row data was validated on write). Repositories expose `find()` (nullable) vs `get()` (throws `NotFound`).

### E-034 [MEDIUM] — `Order::confirm()` shown two contradictory ways

V4.2 §5.3 threw a `DomainException` from `confirm()`; §25 returned a `Failure` from the same method — contradictory, and a symptom of the missing tie-breaker (R2-A).

**Resolution.** A state-transition / invariant guard is a **caller contract breach → fail-fast domain exception**, paired with a `canX()` query so callers can avoid the exception. Both §5.3 and §25 now show `confirm()` throwing, with `canConfirm()` alongside (§8.1, §8.5).

### E-035 [MEDIUM] — "No `Interface` suffix" rule contradicted the ecosystem's own `ExceptionInterface`

§18 banned the `Interface` suffix, yet §8.4 references `Contract\Exception\ExceptionInterface` — a real ecosystem base contract that carries the banned suffix. A dogfooding check flagged the contradiction.

**Resolution.** A narrow **carve-out** (§16.3): a base/root contract may keep the suffix when its bare noun collides with a language or core type (`Exception` is reserved), as PSR does. The ban still applies to all ordinary capability interfaces. §18 and §29.2 updated to reference the carve-out.

### E-036 [MEDIUM] — `find()`/`get()` was stated as settled fact, but the ecosystem is inconsistent

§9.3 presented "`find()` nullable vs `get()` throws `NotFound`" as established, while the codebase actually uses `find()` both ways and has no consistent `get()`.

**Resolution.** §9.3 now labels the split a **RECOMMENDED convention** that *fixes* the inconsistency, with an explicit migration note (rename throwing `find()` → `get()`; keep `find()` strictly nullable). New code MUST follow it; existing code migrates on next touch.

### E-037 [LOW] — Unsupported performance figure

The §1.1 trade-off table asserted immutability costs "+0–18% CPU" with no benchmark.

**Resolution.** Replaced with "small, workload-dependent (PHP copy-on-write softens it)." The spec makes no unbenchmarked numeric claims.

### E-038 [MEDIUM] — P5 formal definition omitted its fourth signal

§3 stated P5 as `∃ trace ∧ ∃ metrics ∧ ∃ structured_log` (three) while its own prose claims **four signals** (adding continuous profiling, introduced at V4.1/E-021). The formula contradicted the text.

**Resolution.** The P5 formal definition now includes `∧ ∃ profile(op)` (§3). No semantic change — the four-signal P5 was already the intent since V4.1; the formula merely under-stated it. This is a binding ARFA-1.3 erratum, not a version bump.

### E-039 [MEDIUM] — Inaccurate "semantics unchanged from 1.2" provenance

§3 asserted the principle semantics were "unchanged from 1.2," but 1.3 had in fact refined P5 (three pillars → four signals) and P2 (Result-typed / pipeline realization) relative to 1.2. The claim was false.

**Resolution.** §3 now states that principle *names and intent* are stable since 1.2, and a new **ARFA changelog (§3.1)** records exactly what 1.3 refined. It also affirms that the V4.x Specification work is Specification-level, so **ARFA remains 1.3** — no bump is warranted. (Errata are made binding in place, as PHP-FIG does for PSR errata.)

### E-040 [CRITICAL] — Property hooks on `readonly` properties do not compile (E-002 was half-resolved)

E-002 banned only `set` hooks on readonly properties; §5.1, §5.2, §11 and §30 still allowed `get` hooks in `readonly` classes. The §5.2 `EmailAddress` and §8.2 `AuthorizationResult` examples failed on PHP 8.4.23 and 8.5.8 with *"Hooked properties cannot be readonly"*. The restriction is part of the language, and the RFC that proposed relaxing it was declined. Found by the first real `php -l` run, which closes proof-checklist item A7.

**Resolution.** No hook of any kind on a readonly property; a `readonly class` therefore declares no hooks (§11). Value Objects default to `final readonly class` with derivations as **query methods** (`domain()`, `isGranted()`), the shape `kariricode/authorization` already ships; an alternative form (`final class`, every backed property `readonly`, get-only virtual hooks) is allowed and conformance-checked (§5.2, §5.4, §29.2). DPOs declare no hooks. CI now compiles every PHP example on 8.4 and 8.5 (`tools/php_snippets.py`).

### E-041 [HIGH] — Reconstitution through `setValue()` re-validated via `set` hooks

§9.2 promised reconstitution without re-validation, but `ReflectionProperty::setValue()` and scope-bound closures both run `set` hooks, which §11 allows on Entities, so legacy rows were rejected. Virtual properties have no backing store, and re-initializing a `readonly` property through Reflection throws.

**Resolution.** Hydrators write backed properties with `setRawValue()` (PHP 8.4+), keep the bound-closure fast path only for properties without a `set` hook, skip `isVirtual()` properties, and hydrate a new instance on refresh (§9.2, §11). Each behavior is verified on 8.4 and 8.5.

### E-042 [MEDIUM] — §8.2's `ValidationResult` contradicted §18 and P1

The example contract exposed `getErrors()`, an accessor banned by §18, and mutators on a "Result", which reads as a P1 violation.

**Resolution.** The pattern is named: a **Collecting Parameter** (Beck, 1997), a request-scoped accumulator that mutates during one validation pass and is read-only once returned; P1's value immutability does not apply to it. The contract uses PHP 8.4 interface properties (`$isValid`, `$errors`) and shows an implementation. `kariricode/validator` currently exposes `isValid()`/`getErrors()` methods; it adds the properties now and drops the methods on its next major. §18 now bans *zero-argument* `getX()` accessors and `setX()` mutators over stored state, and names the alternatives.

### E-043 [MEDIUM] — §16.3's rationale misstated PHP-FIG, and the ecosystem diverges from the rule

E-035 claimed that PSR suffixes only base contracts. PHP-FIG's naming bylaw requires the `Interface` suffix on *every* interface and binds only code released by PHP-FIG. Separately, the ecosystem does not apply §16.3 uniformly: `kariricode/contract ^4.1` (Configurator ADR-007) introduced suffixed shared contracts and deprecated their unsuffixed aliases, while component-local interfaces remain unsuffixed.

**Resolution.** Rationale corrected; `Psr\*` interfaces are exempt from the naming check. **Open decision for the author:** whether shared contracts in `kariricode/contract` follow §16.3 or ADR-007. Until then the naming check reports suffixed `KaririCode\Contract\*` interfaces without failing, and enforces the rule on component-local interfaces.

### E-044 [LOW] — `extra.kariricode.spec` was shown in the README but undefined in §4

**Resolution.** §4 defines `spec` as RECOMMENDED: it records the Specification version the component was verified against. Gate G4 still requires only `arfa.level` and `asvs.level`.

### E-045 [LOW] — External references without a pinned version

"NIST SP 800-63" carried no revision, and E-031 described PER Coding Style as "currently 3.0".

**Resolution.** The Specification cites **NIST SP 800-63-4** (final, 31 July 2025; A07 controls cite SP 800-63B-4) and **PER Coding Style 3.1**, the version PHP-FIG now publishes.

### E-046 [LOW] — The spec's own formatting contradicted PER-CS 3.1

§25 imposed a hard 120-column limit, which PER-CS 3.1 forbids (section 2.3); §7 wrote `static fn (` with a space, which PER-CS 3.1 forbids (section 7.1); §9.1 had no blank line after `namespace` (PER-CS 3.1, section 3). PHP-CS-Fixer's `@PER-CS` ruleset confirmed the last two.

**Resolution.** Soft limit 100, no hard limit; `fn(` without a space; blank line after `namespace`. Components with `fn (` (for example `kariricode/validator`) migrate with their next formatting pass.

### E-047 [LOW] — The §5.2 example leaked PII into an exception message

`"Invalid email: {$address}"` echoed the rejected address; §23.7 requires PII redaction in telemetry, and exception messages reach logs.

**Resolution.** Generic message (`Invalid email address.`); rejected values are never echoed into messages.

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Module: Changelog & Errata. Part of the KaririCode Specification V4.3.3; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
