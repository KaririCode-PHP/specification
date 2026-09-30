# KaririCode Specification V4.3.3 — Part VI — Process & Governance

> **KaririCode Specification V4.3.3 · ARFA 1.3** — §28–§33: The 18 Principles, Quality Gate, PHP 8.4+, Ecosystem, Versioning, Migration. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 28. The 18 Principles (re-grounded)

**Classic SOLID + Clean Code (1–10):** Single Responsibility; Open/Closed; Liskov Substitution; Interface Segregation; Dependency Inversion; DRY; KISS; YAGNI; Separation of Concerns; Law of Demeter — *now operationalized as connascence locality (§15)*.

**Modern Best Practices (11–15):** Immutability by Default; Composition over Inheritance (GoF); Fail Fast — *for invariants; fail **closed** for security (§8)*; Type Safety over Runtime Checks — *strengthened to "make illegal states unrepresentable" (§6)*; Explicit over Implicit.

**ARFA-Specific (16–18):** Zero External Dependencies — *runtime business logic only; core crypto and dev tooling exempt (§20.4, §19.6)*; Protocol Agnosticism (Hexagonal); Continuous Observability — *four correlated signals (§3 P5)*.

## 29. Quality Gate

Score is computed from automated checks, not self-assessment (E-006).

### 29.1 Automated verification

| Check | Command | Pass criteria |
| --- | --- | --- |
| Static analysis | `composer phpstan` | level max, zero errors |
| Code style | `composer cs-check` | PER Coding Style 3.1 clean |
| Complexity | `composer complexity` | within budgets (§13) |
| Unit tests | `composer test` | 100% green |
| Mutation | `composer mutation` (Infection or equivalent) | MSI ≥ 80% on domain (§19.4); legacy per §19.7 grace |
| Conformance | `composer test-conformance` | all rules pass |
| Type coverage | `composer psalm` | strict, zero errors |
| Security | `composer security` | secrets clean, deps pinned, fail-closed suite green |

### 29.2 Conformance test rules

No serialization methods on domain objects; no `fromArray()`/setters on domain objects (reconstitution via Hydrator only, §9.2); no `Interface` suffix on capability interfaces (sanctioned base/root contracts per §16.3 are exempt; vendor `Psr\*` interfaces are ignored; suffixed `KaririCode\Contract\*` interfaces are reported, not failed, pending E-043); no hooks on readonly properties or in readonly classes (§11); every backed property of a non-readonly VO is `readonly` (§5.2); no zero-argument `getX()` accessors or `setX()` mutators over stored state (§18); no `Manager`/`Helper`/`Util`; no magic methods; no exceptions for expected validation/authz outcomes (use domain Result objects); no fail-open `catch` on security paths; no mutable `static`/global state; no primitive obsession on public APIs; inheritance depth ≤ 2; complexity within budgets; connascence across package APIs limited to Name/Type; all ADR/SPEC references intact.

### 29.3 Production-readiness gates

| Gate | Criteria | Automated |
| --- | --- | --- |
| G1 | All §29.1 checks pass | Yes |
| G2 | Docs meet 5/5 criteria (§17) | Partial |
| G3 | No P0 in manual review | No |
| G4 | `arfa.level` **and** `asvs.level` declared | Yes |
| G5 | Zero known antipatterns (§18) | Yes |
| G6 | Security gate (§24) passes | Yes |

## 30. PHP 8.4+ Required Features

Property hooks (computed/validation only, non-readonly properties only); asymmetric visibility (Entities, Collecting Parameters); readonly classes (DPO/VO, never with hooks: compile error, §11); pure enums (default) and backed enums (external boundary); typed class constants; `array_find`/`any`/`all` over manual loops; constructor promotion; named arguments at 3+ params or ambiguous booleans; first-class callable syntax.

## 31. Ecosystem Integration

- **Zero circular dependencies.** All inter-component coupling resolves through `kariricode/contract` (interface-only, zero runtime deps). Across a component's public API, only Connascence of Name/Type is allowed (§15).
- **`Contract` package** also provides the cross-cutting abstractions used by the rules above: the domain Result types (`Result\ValidationResult`, `SanitizationResult`, `TransformationResult`) and an *optional* functional `Result\Result` (§8.6); the `Exception\*` hierarchy (§8.4); `SerializableData`; the `Hydrator` contract (§9.2); `Clock`, `RandomBytes`, and `ContextStorage` (§12, §19.2).
- **Project structure:** `src/{Contract,ValueObject,Core,Configuration,Exception,Event,Integration,Provider}`, `tests/{Unit,Integration,Conformance}`, plus `composer.json`, `phpunit.xml.dist`, `phpstan.neon`, `psalm.xml`, `infection.json.dist`.
- **Accepted abbreviations** (do not expand): `ct`, `conn`, `tx`, `cmd`, `ctx`, `db`, `i`/`j`, `_`, `sw`.

## 32. Versioning & Release Governance

- **Semantic Versioning** for every component; this spec follows it (V4.1 → V4.2 = corrections absorbed into an additive minor).
- **Conventional Commits** for an automatable history and changelog.
- **Supply-chain integrity (A03:2025):** committed `composer.lock`, generated **SBOM** per release, signed tags/artifacts, pinned CI actions, dependency review on every change.

## 33. Migration from V4.3.2

*V4.3.3 is a patch: it corrects rules that no conforming code could have satisfied, because the examples did not compile. ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Hooks on readonly (E-040).** Remove every hook from `readonly` properties and `readonly class`es. Turn derivations into query methods (`domain()`, `isGranted()`), or move the VO to the alternative form (§5.2) with every backed property `readonly`. `php -l` on PHP 8.4+ rejects the old shape.
2. **Hydrators (E-041).** In the ORM's `ReflectionHydrator`/`ReadonlyHydrator`, write backed properties with `setRawValue()`, keep the bound-closure fast path only for properties without a `set` hook, skip `isVirtual()` properties, and hydrate a new instance on refresh.
3. **`ValidationResult` (E-042).** Expose `$isValid`/`$errors` as properties now; deprecate `isValid()`/`getErrors()` and remove them on the next major of `kariricode/validator` and `kariricode/contract`.
4. **Naming check (E-043).** Exempt vendor interfaces (`Psr\*`); report, without failing, suffixed `KaririCode\Contract\*` interfaces until the author settles the open decision.
5. **Composer metadata (E-044).** Add `extra.kariricode.spec` with the Specification version the component was verified against (recommended).
6. **Formatting and references (E-045, E-046).** Pin tooling to PER-CS 3.1: `fn(` without a space, a blank line after `namespace`, no hard line limit. Cite NIST SP 800-63-4.
7. **PII in messages (E-047).** Remove rejected input values from exception messages.

### Migration from V4.3 / V4.3.1 (carried forward)

*V4.3.1 and V4.3.2 are patches. V4.3.2 needs no code action — the P5 formula and the ARFA provenance (E-038/E-039) are documentation errata only. Apply the three V4.3.1 steps below, then the V4.2 list.*

1. **`Interface` suffix (E-035).** Keep the suffix only on sanctioned base/root contracts (`ExceptionInterface`); confirm every *capability* interface is unsuffixed. Update the conformance check to whitelist root contracts.
2. **`find()`/`get()` (E-036).** Rename any `find()` that throws `NotFound` to `get()`; ensure `find()` is strictly nullable. New code follows the split immediately; existing code migrates on next touch.
3. **No unbenchmarked numbers (E-037).** Remove any carried-over performance figures lacking a benchmark; state costs qualitatively or cite measurements.

### Migration from V4.2 (carried forward)

1. **Error strategy (§8).** Replace any generic `Result<T,E>` used as the default failure mechanism with the hybrid: domain Result objects (`ValidationResult`, `AuthorizationResult`, component-local `OperationResult`) for expected outcomes; domain exceptions from `Contract\Exception\*` for state-transition/invariant breaches and faults (E-032).
2. **State-transition guards (§8.5).** For each guarded mutation, add a `canX()` query and make the command throw a specific domain exception on breach; remove `Result`-returning state transitions (E-034).
3. **Reconstitution (§9.2).** Ensure no domain object has `fromArray()`/setters; rebuild via the `Hydrator` (`newInstanceWithoutConstructor`, no re-validation) (E-033).
4. **Optional monad (§8.6).** If you keep a functional `Result`, mark its templates invariant and add the localized `@phpstan-ignore` on pass-through returns; do not use it where a domain Result or thrown exception is clearer.
5. **Carried-forward V4.1→V4.2 items still pending:** block-body methods (E-023), complete any optional-`Result` implementation (E-024), state the "DPO" canonical equivalent on first mention (E-025), PER Coding Style floor + `cs-check` (E-031), Testing Standard incl. property-based + mutation gate with `require-dev` tooling (E-028/E-030), Concurrency & State Safety incl. `ContextStorage` and per-coroutine connections (E-029).
6. **Carried-forward V4.0→V4.1 items still pending:** fail-closed audit, primitive-obsession sweep, complexity refactors, connascence review, SBOM, design tokens + WCAG 2.2 AA.

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Module: Part VI — Process & Governance. Part of the KaririCode Specification V4.3.3; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
