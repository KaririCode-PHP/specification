# KaririCode Specification V4.12.0 — Changelog & Errata

> **KaririCode Specification V4.12.0 · ARFA 1.3** — E-001 … E-103: every correction, with method and resolution. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

Errata E-001 … E-012 (resolved in V4.0) and E-013 … E-022 (resolved in V4.1) remain resolved and are carried forward. V4.2 added E-023 … E-031 from an adversarial self-review; V4.3 added E-032 … E-034, resolving the two open architectural decisions by grounding them in the actual ecosystem; V4.3.1 added E-035 … E-037, closing the three gaps the V4.3 proof-checklist found; V4.3.2 added E-038 … E-039, making the ARFA 1.3 errata binding; V4.3.3 added E-040 … E-047, found by the first review that compiled every example with real PHP (8.4.23 and 8.5.8) and audited the repository with specialized tools; V4.4.0 added E-048 … E-061, grounded in KaririCode Devkit 1.5.0 and in a survey of the twenty component repositories; E-060 and E-061 align the Specification with the ARFA 1.3 text, now kept next to it. V4.5.0 adds E-062 … E-066, which turn §17 into the documentation standard and state what a version number promises (§32.3), grounded in a survey of how the twenty components document their code. V4.6.0 adds E-067 … E-069: a rule for algorithmic cost and a method for performance numbers, each proved by measurement and implemented by KaririCode Devkit 1.7.0, and a reference toolchain brought up to that release. V4.6.1 added E-070, which names the Devkit release that checks against V4.6.0 and records the signed `v4.6.0` tag, and E-071, which stated the timestamp precision a PHP implementation of ARFA can meet. V4.6.2 added E-072, which corrected the DPO examples. V4.7.0 adds E-073 … E-077: the shape of an exception class, where it is built and the family it takes, grounded in `kariricode/exception`, `kariricode/contract`, ADR-001 and a survey of 26 component repositories, and an inline override of an analyser counted as a suppression. V4.8.0 adds E-078 … E-092, grounded in 23 experiments of `KaririCode-PHP/examples` (`spec-experiments/`), each with its hypothesis committed before it was measured, and in the `src/` of 58 repositories: instruction lanes for the request path, measured hot paths and five more rules of algorithmic cost; the measured price of types, immutability, exceptions, accessors and callbacks; how to choose a name, the names that contradict their declarations, the suffix of `kariricode/contract`, the abbreviations and the test names in use; and the shape of a condition. V4.8.1 adds E-093, which names the Devkit release that reports and proves the rules of V4.8.0 and records the signed `v4.7.0` and `v4.8.0` tags, and E-094, which asks a proof workload to read what its form builds. V4.9.0 adds E-095 and E-096: what a component owes its configuration, and that a test does not copy a published type, grounded in a review of the ecosystem's integrations with `kariricode/configurator`. V4.10.0 adds E-097, the separate governed admission scope for the documentation portal, and E-098, explicit admission of an alternative rule engine. V4.10.1 adds E-099, clarifying the cognitive-complexity reference. V4.10.2 adds E-100, transporting four verified historical cognitive exceptions without adding any new ones. V4.11.0 adds E-101, which requires the README of an implemented library to show what the library can do, grounded in two revisions of the README of `kariricode/nosql`. V4.11.1 adds E-102, the closed Contract 3.0 retirement. V4.12.0 adds E-103, which separates who runs the security gate from who decides it, grounded in the receipts of 55 repositories.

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

### E-048 [MEDIUM] — §29.1 named Composer scripts, not what they run

V4.3.3 listed `composer phpstan`, `composer cs-check` and the rest, and left each component to decide what the script ran and with which configuration. The components converged on KaririCode Devkit behind those scripts (a `devkit.php` in 20 of 20), but the specification named neither the commands nor where their configuration lives, so two components could pass "the same gate" at different strengths.

**Resolution.** §29.1 keeps the script names as the interface and names the Devkit command each runs, with the configuration committed at the repository root (`root_configs: true`, as all 20 components set it). Devkit 1.5.0 is the reference toolchain; another runner conforms when the criteria hold.

### E-049 [MEDIUM] — §29.1 pass criteria were open to interpretation

"Strict" set no Psalm level; "PER Coding Style 3.1 clean" named no rule set, and PHP-CS-Fixer ships none for 3.1; "100% green" let PHPUnit exit 0 with risky tests, warnings, notices and deprecations; and §19.5 declared coverage floors that no row of §29.1 checked. The components filled the gaps unevenly: PHPStan `level: max` in 20 of 20, Psalm `errorLevel="1"` in 19 (one at level 2, with baselines), PHP-CS-Fixer on a 3.0 set in 14, on `@PER-CS2.0` in 5 and on the moving `@PER-CS` alias in 1, `failOnRisky` and `failOnWarning` in 20 but `failOnNotice` in 16. Devkit's generated defaults sit below all of them: PHPStan level 9, Psalm level 3, `@PSR12`, and PHPUnit that does not fail on risky tests or warnings.

**Resolution.** Exact criteria in §29.1: PHPStan `level: max` (the highest level, 10 in PHPStan 2) over `src`, zero errors, no baseline; Psalm `errorLevel="1"`, zero errors, no baseline; PHP-CS-Fixer `@PER-CS3x0`, with §25 deciding where 3.0 and 3.1 differ; `failOnRisky`, `failOnWarning`, `failOnNotice` and `failOnDeprecation`; a coverage row for the floors of §19.5; MSI and covered-code MSI ≥ 80% (§19.4). A component that relies on Devkit's generated configuration does not meet §29.1; the gap in those defaults is recorded as F6.

### E-050 [MEDIUM] — §19.6 put the toolchain in `require-dev`; the components keep it out

§19.6 called `require-dev` tooling "permitted and expected". No component does that: all 20 install their QA toolchain through Devkit into `.kcode/`, pinned by exact versions in `devkit.php`, and keep `require-dev` for libraries their suites use (PSR-7 implementations, a reference parser for differential tests). Exact versions pin the direct tools only. The resolved graph behind them, over a hundred packages in the framework's SBOM, is pinned only by `devkit.lock`, which 1 of the 20 commits, and no rule audited it.

**Resolution.** §19.6: the toolchain is provisioned outside the component and pinned by `devkit.php` and the committed `devkit.lock` (`kcode init --lock`); `require-dev` holds only what the suites use. §31 lists the files, and §24.2 audits the toolchain lock like the runtime lock.

### E-051 [MEDIUM] — §13 did not say how its budgets are measured, and contradicted itself

§13 called a flat 12-arm `match` "high-cyclomatic but … acceptable", yet a McCabe count gives it 12, over the ≤ 10 budget. Nothing said whether the count starts at 1 or whether `??`, `&&` and `catch` count, so two tools could disagree on the same method. The ≤ 4 parameter budget, whose remedy is a Parameter Object, failed the Parameter Object's own constructor. And there was no rule for breaches in existing code.

**Resolution.** §13.1 defines the count that Devkit's `kcode complexity` applies: cyclomatic is 1 plus the decisions, a `match` counting once (the one deliberate departure from McCabe, which makes the example and the budget agree); nesting counts from the method body; the all-promoted constructor of a `readonly class` is exempt from the parameter budget; public methods are reported only. Cognitive complexity is PHPStan's rule at 15. §13.2 admits a committed baseline for legacy breaches, each with its reason, that only shrinks; 19 of the 20 components already keep one.

### E-052 [LOW] — Gate G2 was "Partial" without saying which part is automated

G2 required the five documentation criteria of §17 and marked itself *Partial*, but no section said what a tool checks and what a reviewer judges, nor which documents a component must have.

**Resolution.** §17 states what is mechanical (`README.md`, `LICENSE` and `composer.json` present, local links and anchors resolving, PHP examples in the documentation tokenizing, docblock coverage of the public API; Devkit's `kcode docs:quality`) and that C1–C5 stay a reviewer's judgment. It lists the required documents: a README with a *Conformance* section, as Devkit's README standard lays it out; `SECURITY.md` (§24.5); `LICENSE`; the quality record (§29.4).

### E-053 [LOW] — Gate results had no required record

E-006 replaced self-assessed scores with automated checks, but the specification never said where the measured results go. Each component writes them anyway: `docs/quality/QD-V433-COMPLIANCE.md` in 19 of 20, and an older `QD-V40` record in the twentieth, in a shape the specification did not define.

**Resolution.** §29.4 defines the record: the status of the automated gates, the measured value of each §29.1 check, accepted baselines with their reasons, the run that reproduces the measurement, and what still needs a reviewer, never a score. Machine evidence from `kcode assure --evidence` is optional and is verified against a digest carried apart from it.

### E-054 [HIGH] — The security gate could pass on a check that never ran

§24 required "secret-scanning is clean" and the other checks, but did not define when a check counts as passed. A scanner that crashed, timed out, was not installed, or was silenced by a marker in the scanned code reports no findings, and "no findings" read as clean: the gate that enforces fail-closed behavior (§20) itself failed open (A10:2025). Nor did §24 say which severity blocks, what an ungraded finding does, or how a run is evidenced.

**Resolution.** §24.1–§24.4: three results (`passed`, `failed`, `incomplete`, exit 0, 1 and 2), and incomplete never passes; the required checks (§24.2); an owner policy at `medium` or stricter, where an ungraded finding blocks and confidence never waives one; no suppression from inside the scanned code; tools pinned by SHA-256; normalized findings and evidence bound to the revision and verified by recomputing the decision. Devkit's security specifications (SPEC-005 and SPEC-009 to SPEC-011) implement exactly these rules.

### E-055 [MEDIUM] — §23 named practices, not the constructs a tool can flag

"Parameterized statements everywhere" and "no `unserialize()` of untrusted input" are right, but cannot be checked as written, and several weaknesses had no rule: dynamic `eval()`, fast digests over passwords, ECB mode, tokens derived from `uniqid()` or `time()`, disabled TLS verification, XML external entities.

**Resolution.** §23.1, §23.3 and §23.4 name the forbidden constructs with their CWE ids, which match the eight PHP rules Devkit ships. The new §23.8 forbids re-enabling entity substitution or DTD loading on untrusted XML (`LIBXML_NOENT`, `LIBXML_DTDLOAD`, `LIBXML_DTDVALID`), as the PHP manual advises for libxml 2.9 and later.

### E-056 [MEDIUM] — Configuration outside PHP code had no control

§23.6 covered the error handler, but nothing covered the files that configure PHP, Composer and containers, where one setting reopens a class of attack: `allow_url_include`, session ids in URLs, `secure-http: false`, `allow-plugins: true`, `latest` base images, piped install scripts, containers that run as root.

**Resolution.** The new §23.9 lists the forbidden settings with their CWE ids, matching Devkit's configuration rules; the CI rules are in §32.1.

### E-057 [HIGH] — "Pinned CI actions" and "signed artifacts" were slogans

§32 asked for pinned actions and signed artifacts, but said nothing about token scope, persisted credentials, `pull_request_target`, untrusted values in shell steps, timeouts, install-time code execution, or how a built artifact is shown to come from its revision. Measured on 2026-12-10: 19 of the 20 component workflows set no job timeout, none installs with `--no-scripts --no-plugins`, and one checkout keeps its credentials.

**Resolution.** §32.1 (CI hardening) and §32.2 (release integrity: signed tags, `sha256sum` checksums, a build-provenance attestation verified for the expected repository, revision, ref and workflow, a CycloneDX SBOM with scopes and dependency graph; no SLSA level claimed). Grounded in Devkit's SPEC-012 and its release admission (`kcode security:release`).

### E-058 [MEDIUM] — The security document and the handling of reports were undefined

§22 and §24 asked for "a threat-model note" and a "security doc" listing ASVS requirements, without saying what either holds, and the specification had no process for a reported vulnerability. 18 of the 20 components keep a `SECURITY.md`; their contents vary.

**Resolution.** §24.5 defines `SECURITY.md` (supported versions, private reporting, a threat model with controls, residual risk and ASVS references, the ASVS map to tests, the supply chain), the shape `kariricode/framework` already uses. §24.6 defines handling after ISO/IEC 30111 and disclosure after ISO/IEC 29147, with acknowledgement and triage targets of 7 and 14 days, as Devkit's security policy sets them.

### E-059 [LOW] — §26 governed CLI text but not what other programs read

A command that exits 0 when it could not run is indistinguishable, to CI, from a pass; §26 covered colors and messages only.

**Resolution.** §26 adds `--json` output (one document on standard output, diagnostics on standard error) and the exit statuses 0 (passed), 1 (findings) and 2 (could not complete), as Devkit's commands use them; a check that did not run never exits 0.

### E-060 [MEDIUM] — §4 defined conformance levels differently from ARFA 1.3

§4 defined two levels by principle set (L1 *Structural*: P1, P4, P5; L2 *Reactive*: all five) and tied P2 and P3 to a persistent runtime (§3.2). ARFA 1.3, the architecture's own text, defines three levels by capability: level 1 (*Core*) already runs a synchronous pipeline and evaluates adaptive rules after each request; level 2 (*Reactive*) adds Future-based composition over a non-blocking event loop; level 3 (*Full*) adds worker mode, WebSocket and SSE streaming and adaptation across requests, which §4 had placed at L2. Once both texts sat in one repository, the conflict was explicit, and the architecture's text governs.

**Resolution.** §3.1, §3.2, §4 and §12 follow ARFA 1.3's three levels, and P1, P4 and P5 stay required at every level. The numbers keep their meaning for the components measured: 18 of the 20 declare level 1, and `kariricode/async` (Promises, coroutines, schedulers) declares level 2, which matches ARFA's *Reactive*; none has to change. Gate G4 accepts levels 1 to 3.

### E-061 [MEDIUM] — §3 described ARFA 1.3 from the 1.2 line, not from the 1.3 text

With the ARFA 1.3 text in this repository, §3 and §3.1 disagree with it. ARFA 1.3 names P3 *Metric-Driven Adaptive Control* and P4 *Protocol Independence*, where §3 kept the 1.2 names; its P5 formula has three signals (trace, metrics, log), where §3 had four and E-038 called the fourth a binding ARFA erratum; and its own list of 1.3 changes (conformance levels, copy-on-write, a retention policy, heuristic control, runtime requirements, performance bounds) is not the list §3.1 gave, which credited ARFA with `BudgetedAdaptiveContext` and profiling.

**Resolution.** §3 uses ARFA 1.3's names and formulas, and §3.1 restates ARFA's own list of 1.3 changes. What ARFA does not contain stays, as KaririCode requirements: profiling as the fourth P5 signal, the budgeted adaptive loop, and composition over the success track (§8). Nothing changes for components. Moving profiling into ARFA itself would be an ARFA change, for its author to decide (proof checklist F10).

### E-062 [MEDIUM] — §17 covered the reference, not the reader who comes to learn or to do

§17 judged the docblock of a public class and listed the required documents; it said nothing about documentation that teaches a first use or answers a task, nor how a reader finds the document for a need. Measured on 2026-12-11 across the 20 components: 218 decision records, 27 specifications and 55 other documents (in 15 components), none of which says which need it serves; every README has a *Usage* section, and no component has a tutorial or how-to guide.

**Resolution.** §17.2 adopts the four kinds of Procida's *Diátaxis* (tutorial, how-to guide, reference, explanation), with where each lives and which is required: the README's *Usage* is the required tutorial, the docblocks are the reference, decision records the explanation; how-to guides are required when the tasks of the `@api` surface do not fit in the README. The README gains *Limits* and *Compatibility* sections next to *Conformance* and *Security*.

### E-063 [MEDIUM] — Examples were parsed, never run

E-052 made "the PHP examples in the documentation tokenize" the machine check. A parsed example can still call a method that does not exist, pass the wrong arguments or produce another result than its text says. Measured on 2026-12-11: the READMEs and `docs/` of the 20 components hold 248 PHP examples; 6 are complete programs (`<?php`), so `docs:examples:verify --require-complete` treats the other 242 as fragments, and 6 assert a result. One component runs its examples: `kariricode/processor-pipeline` executes the 98 fenced `php` blocks of its docblocks, each in a fresh process after a shared prelude with assertions on (`tests/Documentation/DocblockExamplesTest.php`), and marks a fragment `// illustrative`.

**Resolution.** §17.3 makes that practice the rule: every PHP example of the README, of `docs/` and of a fenced docblock block runs after the autoloader and an optional `tests/Documentation/prelude.php`, with assertions on; a fragment opens with `// illustrative` and is not run; C4's short form stays a sketch, and decision records, which are not edited once accepted, are exempt. The check is `kcode docs:examples:run` (§17.6), not yet released (proof checklist F11).

### E-064 [MEDIUM] — Semantic Versioning without saying what it covers

§32 applies Semantic Versioning to every component, but no section said which code the version number protects. Measured on 2026-12-11: `kariricode/parser` declares it (ADR-019: each of its 320 types is `@api` (146), `@experimental` (113) or `@internal` (61), and a conformance test checks it); 7 other components tag 13 types `@internal`, and none tags `@api`. The portal therefore lists every public type of 19 components as a candidate, "not a support guarantee", and a consumer cannot tell a stable entry point from plumbing.

**Resolution.** §32.3: one tier per public type (`@api` covered, `@experimental` outside the promise with upgrade notes, `@internal` no promise), what the promise covers, `@api` signatures that expose only `@api` types, deprecation with a minor release of notice, and a README *Compatibility* section. ADR-019 is the model; Symfony's backward-compatibility promise, which excludes `@internal` and `@experimental` code, the precedent. §29.2 checks the tiers.

### E-065 [LOW] — Docblocks and documents had no form a tool could rely on

C2–C5 were content criteria without a written form. The components converged on one anyway: measured on 2026-12-11, of the 1,238 types declared in the `src/` of the 20 components, 1,218 have a docblock and 1,092 write C2–C5 as the five labelled paragraphs `Preconditions:`, `Thread-safety:`, `Side effects:`, `Example:` and `References:`, in 18 components. Because §17 did not name the labels, no tool could rely on them, and the portal showed each docblock as raw text. Of the 394 code fences in the READMEs and `docs/`, 59 name no language, so they are neither highlighted nor parsed.

**Resolution.** §17.1 names the labels and makes C1 the summary sentence. §17.5 asks for what lets people and tools read one source: a lead paragraph, fences with a language, cross-references by identifier (`§N`, `E-NNN`, `ADR-NNN`, `SPEC-NNN`, fully qualified names, `Type::method()`, `{@see}`), diagrams as text, English. The portal renders the labelled paragraphs as each declaration's contract, example and references, and publishes the Markdown of every page with an `llms.txt` index.

### E-066 [LOW] — Claims and limits had no rule

E-037 removed unbenchmarked numbers from the specification's own text; nothing required a component's documentation to say how a number was measured, or what the component does not do. Measured on 2026-12-11: no README uses a promotional adjective ("blazing", "lightning", "high-performance", "zero-cost", "production-ready", "enterprise-grade", "powerful", "seamless", "robust": 0 matches), and `kariricode/parser` ADR-021 shows the form a measured claim takes (corpora, PHP versions, ratios against named parsers); one README of 20, the parser's, has a section on its limits.

**Resolution.** §17.4: a number names its measurement or links to the record that does; a claim can be checked or is not made; the README's *Limits* section states what the component does not do, does not support and its known weaknesses, each with the issue or decision record that tracks it.

### E-067 [MEDIUM] — Nothing ruled the cost that grows with the data

§13 budgets the structure of a method: its paths, its nesting, its parameters. It said nothing about what a loop costs as its data grows, and E-037, which removed unbenchmarked numbers, gave no way to prove a performance rule. A proposal for KaririCode Devkit carried twenty performance rules said to come from `kariricode/parser`'s work; none is in the parser's files or history, and none came with a measurement (Devkit ADR-027). Measured with Valgrind's Cachegrind at three sizes and in three modes, three forms grow quadratically: an `in_array()` search of an array the same loop grows, an array rebuilt by `array_merge()` on each iteration, and a queue drained by `array_shift()`. Each doubling of the array multiplies their instructions by 2^1.93 to 2^1.99, and those of the remedy by about 2^1. A `for` condition that calls `count()` runs 25 to 27% more instructions without the JIT and 2.9% more with it, and an array passed by value and then modified is copied once per call: both are linear. The other proposed rules had no measurement.

**Resolution.** §13.3 makes the three forms rules, `KC-PERF-001` to `KC-PERF-003`, each with its remedy, and makes a proof the condition of any rule: two workloads counted at n, 2n and 4n in three modes, where each doubling multiplies the flagged form by at least 2^1.8 and the remedy by at most 2^1.2, repeated by CI. A constant-factor cost is not a rule. A legacy finding goes to a baseline that only shrinks, as a complexity breach does (§13.2). §29.1 adds the check, `kcode perf:audit`.

### E-068 [MEDIUM] — A performance number had no method that holds

§17.4 asks a number to name its measurement, not which measurement holds. A timing varies with the machine and the run, and an instrumented run measures something else: an enabled PCOV turns the JIT off with no more than a startup warning, so a JIT timing taken with coverage on is a timing without the JIT, and the cycle collector runs when its root buffer of 10,000 entries fills, which makes a count jump at sizes unrelated to the algorithm (Devkit ADR-027). `kariricode/parser` has the method that held up (its ADR-021): Valgrind counts the instructions of one steady pass with PCOV and Xdebug off, and a gate compares them with a reviewed baseline, as ratios to a reference measured in the same job. Instructions do not replace time: the parser ran 8 to 10% fewer instructions than nikic/php-parser and took 7 to 19% more time (its SPEC-004, section 5.11), so its claim of speed rests on times taken in one run.

**Resolution.** §13.4 makes that method the rule for a performance number. Its instructions are those of a steady pass counted by Cachegrind, in a named mode, from a run that records its runtime and is refused when the record contradicts its mode, gated against a committed baseline that only a reviewed commit changes, with a tolerance of 1% and no pass for a lane that cannot be decided. A claim of speed rests on times, compared only within one run. §17.4 points performance claims at §13.4, and §29.1 adds the check, `kcode perf:cachegrind`, which a component that states a performance number runs.

### E-069 [LOW] — The reference toolchain was out of date

V4.5.0 named Devkit 1.5.0 as the reference toolchain (the index, §29.1, §32.2) and called `kcode docs:examples:run` unreleased (§17.6, proof checklist F11). Devkit 1.6.0 released `docs:examples:run` and `spec:check` on 2026-12-11, and Devkit 1.7.0 the checks of §13.3 and §13.4. The `v4.4.0` and `v4.5.0` tags were signed and published, which proof checklist F2 still listed as to do.

**Resolution.** Devkit 1.7.0 is the reference toolchain. §32.2 names the reference toolchain instead of a version, so it cannot fall behind again; §17.6 names the release of `docs:examples:run`; F11 is closed, and F2 records the two signed tags.

### E-070 [LOW] — The reference toolchain checked against the previous version

V4.6.0 named Devkit 1.7.0 as the reference toolchain (the index, §33). Devkit 1.7.0 implements §13.3 and §13.4, but it bundles the V4.5.0 manifest, so its `kcode spec:check` holds a component to V4.5.0. Devkit 1.8.0, released on 2026-12-11, bundles the V4.6.0 manifest. A survey with Devkit 1.8.0 of the 49 KaririCode-PHP libraries, on 2026-12-11, found the controls of §32.1 and §19.6 still missing where `spec:check` does not look (proof checklist E22). The `v4.6.0` tag was signed and published, which proof checklist F8 still listed as to do.

**Resolution.** Devkit 1.8.0 is the reference toolchain, and §33 moves components to it. F8 is closed and records the signed tag; V4.6.1 is the release candidate (F15). No rule changes.

### E-071 [LOW] — ARFA's nanosecond timestamps have no wall clock in PHP

ARFA 1.3, section 4.2.1, gives a PayloadState and each of its transitions a `timestamp` with nanosecond precision. PHP reads the wall clock at microsecond precision: `microtime()`, `DateTimeImmutable` and so the PSR-20 `ClockInterface`, whose `now()` returns one, carry six digits of the second. `hrtime()` counts nanoseconds from an arbitrary point (PHP manual), so it times durations and cannot date an event. kariricode/framework 4.2.0, the reference implementation of the Core (ARFA 1.3, section 13.2), records nanoseconds since the Unix epoch read from the PSR-20 clock, whose last three digits are always zero, and lists it as a limit (its SPEC-001, L-10). Nothing in this specification said whether that meets ARFA.

**Resolution.** §4 states the precision a PHP implementation can meet: a timestamp is the nanoseconds since the Unix epoch at the precision of the wall clock the runtime reads, microseconds in PHP, and a monotonic clock never stands in for it. This is an accepted deviation of the platform from ARFA 1.3, section 4.2.1, not a defect of a component; durations may still be measured with `hrtime()`. No ARFA change: ARFA defines the type, and the Specification how PHP meets it.

### E-072 [LOW] — PHP field attributes in the DPO examples

**Problem.** The sample in §5.1 referenced placeholder rule classes.
The ARFA examples used processor options that the released PHP attributes
do not accept. Linting a class does not instantiate its attributes.

**Resolution.** Use KaririCode rule aliases and structured parameters.
Keep the ARFA release intact and supply [PHP equivalents](../arfa/php-examples.md).
Exercise the examples with the pinned engines, including invalid
input and a successful date transformation. No architecture or rule changes.

### E-073 [MEDIUM] — §8.4 said nothing about the shape of an exception class

§8.4 asked for exceptions in the `Contract\Exception\*` families, with a code from the component's range, and its own examples threw `new InvalidOrderState('Only draft orders can be confirmed.')` (§5.3, §8.5, §25), and SPL's `InvalidArgumentException` and `DomainException`, with no family and no code (§5.2, §7). `kariricode/exception`, whose bases the components extend, sets one final class per failure, built by named constructors whose text states the rule that was broken (its SPEC-001, section 4, and README), but the Specification never said so, and the components diverged: on 2026-12-17, 43 named constructors in 27 classes of 16 repositories took the message, or a part of it, from their caller (`$reason`, `$rule`, `$detail`), so the class no longer stated its failures and a rejected value could reach the text (proof checklist E23).

**Resolution.** §8.4 states the shape: one `final` class per failure, on the base of its family; a private constructor that fixes the code, so only the named constructors build it; one named constructor per rule, with a fixed text and no parameter that carries text; the failure's data in typed `readonly` properties. §18 lists a named constructor that takes the message, and §29.2 checks the shape. The examples of §5.2, §5.3, §7, §8.5 and §25 throw through a named constructor.

### E-074 [MEDIUM] — An exception built away from its throw site reports the wrong line

PHP records the line where an exception object is created, not the line that throws it (PHP manual, `Exception::getLine()`). A method outside the exception's hierarchy that returns one, such as a parser's `private function malformed(string $rule)`, reports its own line for every failure it builds, and the throw site no longer shows which failure it is: two throws through one such helper both reported the helper's line (proof checklist B13), and in `kariricode/redis`, before its ADR-027, fifteen malformed-frame errors reported one line. `kariricode/exception` reports the line that called a named constructor of the exception's own hierarchy (its SPEC-001, section 2.1), but nothing forbade the helper, and the survey found 9 of them in 5 repositories (E24).

**Resolution.** §8.4: an exception is built where it is thrown, by a named constructor of its class; context that several throw sites share comes from a query of the thrower. An adapter at the PSR boundary that maps a caught exception and chains it is not such a helper. §18 lists the helper, and §29.2 checks it.

### E-075 [HIGH] — §8.4 named six families, and none by who must act

§8.4 listed six families; ADR-001 and `kariricode/contract` 2.14 made eight, with three subfamilies of `Runtime`, and made each family the answer every protocol edge gives. Nothing said how a component chooses one, and a client of a dependency chose by the dependency's words: the design of `kariricode/redis`, before its ADR-027, put a malformed reply in `Protocol` and `NOAUTH`, `NOPERM`, `OOM` and `NOGROUP` in `Unauthenticated`, `PermissionDenied`, `ResourceExhausted` and `NotFound`, and `kariricode/nosql` puts a reply of the wrong shape in `Protocol`. Measured with `kariricode/exception` 2.1.11, a malformed reply read as a `Protocol` client fault, which ADR-001 answers with 400 and whose message `Failure::of()` hands to the request's caller, and `kariricode/circuit-breaker`, with its default configuration, did not count it, so a server that sends only garbage never opens the breaker (proof checklist E25). The contract's own texts read otherwise: a store, a peer or a dependency that did not answer as expected is `Runtime`, and capacity the server lacks is `Runtime`, not `ResourceExhausted` (E27).

**Resolution.** §8.4 lists the eight families and three subfamilies and chooses the family by who can fix the failure: the request's caller (its client fault), time or the dependency's operator (`Runtime`, `DeadlineExceeded`), or the component's operator or developer (`Configuration`). A component raises no client fault for what a dependency answered. §18 lists the antipattern; §29.2 checks it through `Category::of()` where a component calls a dependency; §33 says how a released exception moves in a minor release.

### E-076 [MEDIUM] — No family for a misuse of a component's API

`kariricode/contract`'s `Validation` is input the caller can correct, which an edge answers with 422 and shows to the request's caller; its `Configuration` is a setting operators fix. A call the calling code got wrong, such as a command name with a line feed in it or a NaN argument, fits neither text, and §8.1 says only that a contract breach throws. The ecosystem had answered already: six `*MisuseException` classes of `kariricode/async`, `kariricode/eventloop` and `kariricode/queue` are `Configuration`, and the docblocks of two of them call each case "a bug in the calling code" (proof checklist E26).

**Resolution.** §8.4: a misuse of a component's API is `Configuration`, which an edge answers with 500 and a generic message and a queue moves to its dead letters at once (ADR-002); a domain guard the request's caller can correct (§8.5) keeps that caller's client fault. A circuit breaker counts `Configuration` as a failure of the dependency, so a family of its own stays an open decision (F17).

### E-077 [MEDIUM] — An inline override was not a suppression

§29.1 forbade baselines and allowed a `psalm.xml` suppression only for a documented tool limitation, but said nothing of the same silence written inline: `@phpstan-ignore`, `@psalm-suppress`, an `@var` on an expression, an `assert()` or a cast that changes the type an analyser inferred. PHPStan 2.3.7 tells a coding agent to add no `@phpstan-ignore` comment or baseline entry, to override its inferred type with no `assert()` or inline `@var`, and to add no cast just to silence an error (its `src/Command/AnalyseCommand.php`). The survey counted 156 inline `@var` tags before a statement, 45 `@psalm-suppress` and 1 `@phpstan-ignore` in the `src/` of 22 repositories (proof checklist E28).

**Resolution.** §29.1: an inline override is a suppression, allowed only for a documented tool limitation named beside it; the `@phpstan-ignore` that §8.6 accepts on the pass-through returns of the optional `Result`, because PHP has no variance control, is one. §18 lists the antipattern.

### E-078 [MEDIUM] — Only components that stated a number kept their speed, and a time check cannot

§13.4 asked for the instruction gate only of a component that states a performance number (§17.4); any other component kept its speed, if at all, by timing it. On the lab's shared machine, a time check sized for a 2% regression, 15 paired rounds compared by their median ratio and its bootstrap interval, raised a false alarm on identical code in 28 to 30% of its decisions and caught a real 2% regression in 50 to 70%; a 5% regression escaped it once in five. The instruction gate decided all eight cases right, since two runs of one lane differ by at most 21 instructions in 250 to 305 million (proof checklist B14, B15). §29.1 also still named Devkit 1.7.0 the reference toolchain, which E-070 had moved to 1.8.0.

**Resolution.** §13.4: a component on the request path, whose code an application runs for every request it serves, keeps its speed with instruction lanes for its hot operations, whether or not it states a number; times remain the evidence of a claim of speed and never gate. §13.4 adds that a different environment can move a count by up to 0.05%, so a gate compares lanes run in one environment. §29.1 requires the check of such a component and names Devkit 1.8.0. Devkit does not yet know which components are on the request path (F20).

### E-079 [MEDIUM] — The budgets had no answer for a loop a benchmark measures

§14 extracts a method when it earns a name, and §13 caps a method's paths and nesting: right for code that runs a few times per request. In a loop over large data each extraction adds a call per item. One private method costs about 10 ns per call with OPcache and 4 ns under the JIT, 2.7 and 3.1 times the instructions of a tight loop's own work, and each further level multiplies the pass by 1.6 to 1.8 (proof checklist B17). Under the JIT, `max()` of two values costs 2.4 times an explicit comparison in time and `finally` 1.3 times restoring the state on each exit (B18). A component that must keep such a loop fast had to break a budget with no rule saying when that is right.

**Resolution.** §13.5: a loop a benchmark lane of §13.4 measures is a hot path, and only there may code trade a norm for the speed the lane shows. A method may stay above a budget when splitting it would add a call per item; its ADR names the lane, and its complexity-baseline entry gives the reason `hot-path:<lane>`, which lives as long as the lane. §13.5 lists the forms a hot path prefers, each with its measured cost (E-081, E-082, E-092). A hot path never drops a type, a validation or a security control, and outside one every rule stands.

### E-080 [MEDIUM] — Five more loops cost the square of their data

§13.3 makes a quadratic loop a rule only with a proof, and three forms had one. Five more pass the same proof on PHP 8.4 and 8.5 in the three modes, measured by a harness that also reproduced the verdicts of `KC-PERF-002` and `KC-PERF-003` and rejected a linear control (proof checklist B16): `array_unshift()` on the array the loop keeps (exponents 1.97 to 1.99), `in_array()` over `array_keys()` of a map (2.05 to 2.09), a queue drained by `array_splice($a, 0, 1)` (1.97 to 1.99), an array rebuilt with the spread operator, `$a = [...$a, $x]` (1.92 to 1.96), and one rebuilt with the union operator, `$a = $a + [$k => $v]` (1.94 to 1.98); their remedies grow by 2^1.00 to 2^1.04. The spread form is the accumulation `KC-PERF-002` forbids, written without `array_merge()`, so the rule missed it: it appears 36 times in 11 repositories, and `array_unshift()` 3 times in 2 (E29). Two other candidates, a string consumed by `substr()` and a string grown by concatenation, did not pass, and are not rules.

**Resolution.** §13.3 adds `KC-PERF-004` to `KC-PERF-008`, each with its remedy, and their legacy findings go to the audit baseline. The two workloads of each proof are kept as fixtures in `KaririCode-PHP/examples`; until Devkit's CI repeats the proofs and `perf:audit` reports the forms, a review checks them (F20).

### E-081 [LOW] — §30 preferred array callbacks without saying what they cost

§30 lists `array_find`/`any`/`all` over manual loops among the features PHP 8.4 code uses. On a scan of 20,000 elements, a callback form costs 2.3 to 8.7 times the `foreach` in time with OPcache and 4.1 to 20.8 times under the JIT: each element is a call from C back into PHP, 35 to 50 ns whatever the mode, while the `foreach` runs two to three times faster under the JIT (proof checklist B19).

**Resolution.** §30 keeps the callbacks as the default, for their clarity, and states their cost; in a hot path (§13.5) a `foreach` is allowed and expected.

### E-082 [LOW] — Accessors and get hooks were judged by their form alone

§18 forbids accessors over stored state as ceremony, and §30 offers a get hook for a derived value of a non-readonly class. Measured per read, the three forms of a stored property cost the same, `readonly`, `private(set)` and plain (0.99 to 1.04 in time); a zero-argument getter costs 2.4 times a property read with OPcache and 4.8 times under the JIT. A virtual get hook costs what the query method that computes the same value costs without the JIT, and 6.5 times as much under it, 40.6 ns against 6.1 ns per read, slower than the same hook without the JIT (proof checklist B20).

**Resolution.** §18 adds the measured reason to its rule: reading the property is also the fast form. §30 keeps get hooks for derived values, and a hot path (§13.5) computes the value with a query method.

### E-083 [LOW] — The axiom of §1 did not state its price

§1 puts type safety before raw performance without saying what types cost. Scalar parameter and return types cost no instructions with OPcache or the JIT, and 21% of a call without OPcache. A class type makes a call cost 1.38 to 2.84 times the instructions of an untyped one, about 9 ns with OPcache and 20 ns under the JIT, and a typed property write costs 1.37 to 5.09 times an untyped one, about 3 and 7 ns (proof checklist B21).

**Resolution.** §1 keeps the axiom and states its price: a loop that needs those nanoseconds removes calls (§13.5), never types.

### E-084 [LOW] — §1.1 called the cost of immutability small

E-037 replaced an unbenchmarked figure with "small, workload-dependent". Measured, an update through a wither costs 5.2 to 5.4 times a setter without the JIT and 7.1 to 7.4 times under it, and 11 to 15 times on a value object of ten properties, from 1,150 to 4,900 more instructions per update: small where updates are few, which is the common case of a value object, and not in a loop of updates. On PHP 8.5, `clone()` with the new values costs 0.43 to 0.54 of such a wither (proof checklist B22).

**Resolution.** §1.1 states the measured cost. §5.2 says how a wither copies: through the constructor on PHP 8.4, and through `clone()` with the changed values on a wide value object once a component's floor is PHP 8.5, validating only what changed.

### E-085 [LOW] — §8 kept expected outcomes out of exceptions for design reasons alone

§8.1 returns a Result for an expected outcome because the caller must handle it. Measured, a thrown failure caught 10 frames up costs 2.58 times a returned Result with OPcache and 3.47 times under the JIT, and its extra cost grows fourfold from 10 to 50 frames, since PHP records the trace of every frame when it creates an exception; `zend.exception_ignore_args=On` lowers the cost at 50 frames by 30 to 38% (proof checklist B23). A thrown failure costs about 1 to 5 µs.

**Resolution.** §8.1 adds the measured reason: the returned Result is also the cheaper path. Production sets `zend.exception_ignore_args=On`, as PHP's `php.ini-production` does, which also keeps arguments out of traces; §1.1 notes the benefit.

### E-086 [LOW] — Two kept norms rested on argument alone

§13 keeps two budgets because they measure different things, and §6 prefers a value object to a primitive, without measurement. Over the 15,250 methods of 58 repositories the two budgets rank methods almost alike (Spearman's ρ = 0.965) and still flag different methods at their limits: 48% of the cognitive breaches are cyclomatic ones (proof checklist E30). The value object that carries a validated address costs 9 to 10% more instructions than the string, about 140 ns per value, against about 1 µs for the validation either design needs (B24).

**Resolution.** §13 and §6 cite the measurements. No rule changes.

### E-087 [MEDIUM] — §16 named some kinds and did not say how to choose a name

§16 lists boolean prefixes, method patterns and class categories, not how to choose the words, and its prefixes describe less than half of practice. In the `src/` of 58 repositories, 44.9% of the boolean methods start with a prefix of §16.1, a fifth ask with a verb in the third person (`contains()`, `supports()`) and 18.4% are commands that return a success flag; 17.2% of the boolean properties carry a prefix, while 37.8% are adjectives or past participles (`$nullable`, `$deprecated`) that read as predicates without one and 21.9% are bare verbs (`$track`) that read as commands (proof checklist E31). 74% of the typed parameters take their type's head noun, and a type keeps one name in a median 98% of its uses; the defects are synonyms, such as `$meta` and `$metadata` (E33). The literature gives a method: name the concepts a reader needs, take one word per concept, then follow the grammar of the kind (Feitelson et al., 2022; Deissenboeck and Pizka, 2006).

**Resolution.** §16.0 states the three steps and the grammar of each kind, and lets a component keep its vocabulary in `docs/glossary.md`. §16.1 adds the verb in the third person for a predicate method and the adjective or past participle for a boolean property or parameter, and says that a bare verb is not a predicate.

### E-088 [MEDIUM] — The suffix of `kariricode/contract` stayed open after practice had settled it

E-043 left to the author whether `kariricode/contract` suffixes its interfaces, after the contract had added suffixed names (Configurator ADR-007), and the naming check reported them without failing (proof checklist F3). On 2026-12-17, 2 of the contract's 92 interfaces carry the suffix, `ExceptionInterface`, the sanctioned root contract, and `LoggerExtendedInterface`; none of the 351 interfaces of the components does (E31).

**Resolution.** §16.3: the rule governs `kariricode/contract` too. `ExceptionInterface` stays the sanctioned root contract; `LoggerExtendedInterface` is renamed in the contract's next major release, after a minor release that deprecates it; the naming check fails any other suffixed interface (§29.2). F3 is closed. The rename disposition is superseded by the closed retirement in E-102.

### E-089 [MEDIUM] — Names that contradict their declarations

§18 forbade one name that promises what its code does not do, the accessor over stored state. Others are visible from the declaration alone (Arnaoudova et al., 2016). In 58 repositories, three detectors found 37, with no false positive on review: 12 methods named as a question that return another type than `bool`, 20 `setX()` methods that return a value, and 5 properties named as booleans with another type; 16 of them carry a name that something outside the component imposes, PSR-16's `setMultiple(): bool`, the Redis commands `SETNX` and `SETRANGE`, and OpenTelemetry's `shouldSample()` (proof checklist E32). A fourth detector, a plural name with a scalar type, was right in 22% of its findings and is not a rule.

**Resolution.** §18 lists the three, and §29.2 checks them, with a question that returns `void` and a `getX()` or a conversion that returns `void`, which no repository writes today. A name that an implemented vendor interface, a protocol's command or an external specification imposes is exempt, its reason recorded beside it.

### E-090 [LOW] — §31's abbreviations were not the ones in use

§31 accepted nine abbreviations. In the declared names of 58 repositories, 2.86% of the words are abbreviations, and §31's list covers 3.6% of them: `ct`, `tx` and `sw` appear nowhere, while `id` appears 670 times in 43 repositories, `max` 374 times in 38 and `config` 132 times in 21; 28 forms used in three or more repositories make 85% of the abbreviations (proof checklist E34).

**Resolution.** §31 lists the forms used in three or more repositories, keeps `conn`, `cmd` and `ctx`, `i` and `j` for loop counters and `_` for an ignored value, adds `e` for a caught exception and `a` and `b` for the two sides of a comparison, drops `ct`, `tx` and `sw`, and writes every other word out.

### E-091 [LOW] — Tests were named two ways

§19 specified test layers, not test names. Of the 14,236 test methods of 58 repositories, 58.4% are named `testCamelCase` and 41.6% carry `#[Test]` without the prefix; 53 repositories mix the two. By repository, the attribute leads in 30, among them Devkit, `exception`, `framework`, `http`, `redis` and `router`, and the prefix in 28. 84% of the names already state an outcome (proof checklist E35). The data choose neither style; the attribute names the test by the behaviour alone, as §16.0 asks of every name.

**Resolution.** §19.8: a test method carries `#[Test]` and is named, without the `test` prefix, by its subject, its outcome and, when it matters, its condition; a prefixed test is renamed when its file is next changed. §29.2 checks the style.

### E-092 [LOW] — Nothing said how to write a condition that joins several tests

§14 and §25 ask for guard clauses, and §13 counts each `&&` and `||`; nothing addressed the shape of one condition. Of the 13,901 conditions of 57 repositories, 21.65% join two or more tests and 2.19% are hard to read: four or more tests, `&&` mixed with `||`, or a negated group. 98.3% of the methods that hold one pass both budgets, because cognitive complexity charges a chain of like operators once, whatever its length (proof checklist E36). Readers take longer over more negations and over `||` (Baron et al., 2024; Baron and Feitelson, 2026), and a named intermediate result helps where the code is hard (Cates et al., 2021). The forms that name a condition cost differently in a loop: guard clauses nothing, a constant set or table less than the chain it names, a predicate method a call, one variable for the whole about 8 ns with OPcache, parts computed before the `if` up to three times the inline condition, and a specification object 4.5 to 7.1 times; `\in_array()` on a literal array compiles to one hash lookup (B25).

**Resolution.** §25 advises that a hard condition gets a name, in the form that fits where it runs, and that logic is not control flow. §13.5 lists the forms a hot path prefers, and §30 notes that `\in_array()` on a literal array is a lookup. Hard conditions are 2.19% of the ecosystem's, below the 3% at which a check would be proposed, so none is added.

### E-093 [LOW] — The reference toolchain did not check the rules of V4.8.0

V4.8.0 named Devkit 1.8.0 as the reference toolchain (the index, §29.1). Devkit 1.8.0 bundles the V4.6.0 manifest: its `kcode perf:audit` reports `KC-PERF-001` to `KC-PERF-003` only, its CI runs none of the proofs of `KC-PERF-004` to `KC-PERF-008`, and its `kcode complexity` accepts any reason in a complexity baseline, so §13.3 left the five rules to review (proof checklist F20). Devkit 1.9.0, released on 2026-12-17, bundles the V4.8.0 manifest: `kcode perf:audit` reports the eight forms, its CI proved all eight on PHP 8.4.29 (B27), and `kcode complexity` accepts an entry with the reason `hot-path:<lane>` only while `devkit.php` declares the lane (§13.5). The `v4.7.0` and `v4.8.0` tags were signed and published, which proof checklist F15 still listed as to do.

**Resolution.** Devkit 1.9.0 is the reference toolchain (the index, §29.1), and §33 moves components to it. §13.3 names the release that runs the proofs of the eight rules, and §13.5 the check of a hot-path entry. F20 is closed for §13.3 and §13.5; what Devkit does not check yet, the request path and the names of §16.3, §18 and §19.8, moves to F22. F15 records the two signed tags; V4.8.1 is the release candidate. No rule changes.

### E-094 [LOW] — A proof workload could lose its form to OPcache

§13.3 proves a rule with two workloads counted with OPcache and with the JIT, and said nothing of what a workload does with what its form builds. Devkit's first proof of `KC-PERF-008` failed with OPcache and the JIT: its workload rebuilt `$map = $map + [...]` in a loop and never read the map, so OPcache removed the union as dead code, the flagged form cost about five instructions per item, and it grew with exponents 0.87 to 0.99 (proof checklist B28). The same workload returning the size of its map grows with exponents 1.90 to 1.98. The experiments behind E-080 folded each result into a checksum, so their figures stand.

**Resolution.** §13.3 asks each workload to read what its form builds. No rule changes.

### E-095 [HIGH] — Nothing said what a component owes its configuration

`kariricode/contract` defines `ConfigProvider`, and no rule said what a component does with a configuration that is wrong. Four components ran with another value (proof checklist E37): a queue whose container entry was not a driver ran on the in-memory driver and lost its jobs with the process; a template engine skipped a cache, a dispatcher or a logger of another type; an unknown log level became `Debug`, the most verbose; and the console read `debug: 'false'` as true. A builder also accepted two providers of one namespace. Three components of the ecosystem implement `ConfigProvider`; the others are built from typed settings, and a provider would only have repeated their defaults.

**Resolution.** §31.1: who declares configuration, one owner for each namespace, one source for each default, a wrong value refused and an absent one defaulted, no value in the refusal, no default for a secret, and three kinds of evidence that do not stand for each other. §33 gives the steps.

### E-096 [MEDIUM] — A test could copy the type it integrates with

§19.2 asked for doubles of interfaces and said nothing of a test that declares the interface itself. `kariricode/authenticator` 7.1.1 kept a copy of the interceptor contract of `kariricode/grpc` in its tests; the published contract differs from the copy, the tests passed, and loading the real pair on PHP 8.4 is a fatal error (proof checklist B29). `kariricode/tenancy` copies three types of `kariricode/runtime` (E38).

**Resolution.** §19.2: a test never declares a type that another KaririCode component publishes; it requires the component as a development dependency.

### E-097 [HIGH] — The documentation publisher has no non-PHP admission scope

The portal in §17.5 is an Astro/Node project without a Composer package manifest. In DevKit 1.12.1, documentation lint, reference checks, example execution and secret scanning refuse its root before scanning (issue [#47](https://github.com/KaririCode-PHP/specification/issues/47)). The requirement for PHP component identity is correct for that scope. Inventing a Composer project or interpreting a missing check as passed does not resolve the gap.

**Resolution.** §17.7 defines a separate owner-governed portal scope, mandatory evidence, applicability and verification of the exact published artifact. The existing PHP component and security gates remain binding. §29.3 and §33 distinguish the scopes. The DevKit implementation is a subsequent admission requirement.

### E-098 [HIGH] — Valid PHP syntax can leave a rule scan incomplete

The Semgrep 1.188.0 and 1.190.0 PHP parsers report partial parsing for a valid PHP 8.4 constructor-promoted property with asymmetric visibility. OpenGrep 2.2.0 scans the same syntax and matches the 128 labels and 66 expected findings of the existing DevKit corpus, including exact locations and classification. Its signed release was verified against the upstream release workflow; this evidence is bounded to these versions and the tested corpus. A suppression marker can leave a returned finding marked ignored while the process exits zero. An exit code alone is therefore not a verdict.

**Resolution.** §24.2 allows an explicitly selected, separately admitted OpenGrep backend for the existing code and configuration checks without changing the rules, thresholds, other providers or failure conditions. An incomplete report never passes. The DevKit implementation and its reproducible adversarial evidence are subsequent admission requirements.

### E-099 [MEDIUM] — The cognitive-complexity reference did not name its version

The abandoned PHPStan package `tomasvotruba/cognitive-complexity` differs between versions 1.2.0 and 1.3.0, including homogeneous Boolean runs that §13 and §25 already count once. Its suggested successor admitted a fixture with score 16 under the numerical reference. In the measured DevKit and Serializer corpus, 507 of 2,181 scores differed between the two package versions; the first-party scorer matched every 1.3.0 score. Four ceiling breaches were uncovered and corrected in DevKit [#116](https://github.com/KaririCode-PHP/devkit/pull/116) and Serializer [#19](https://github.com/KaririCode-PHP/serializer/pull/19). These are candidate measurements, not release admission.

**Resolution.** §13.1 fixes the numerical reference to version 1.3.0, distinguishes its cognitive-depth conventions from the separate nesting budget, and requires equivalent scores and verified workflow coverage before migrating the abandoned dependency. The ceiling remains 15; independently applicable checks are not removed. The clarification is tracked in issue [#51](https://github.com/KaririCode-PHP/specification/issues/51).

### E-100 [MEDIUM] — Preserve four verified legacy cognitive exceptions during analyser transport

In Parser's signed v5.0.0, the 1.2.0 analyser's four path-specific count-1 exceptions correspond to exactly one violating method in each file. The original analyser identifies these as cognitive, not cyclomatic. The unchanged bodies score 55, 46, 32 and 41 under 1.2.0 and 71, 62, 31 and 67 under 1.3.0; the measured source fingerprints match. The original formal lane in ADR-021 reaches all four, as verified in a separately instrumented workload; the uninstrumented candidate [Parser #274](https://github.com/KaririCode-PHP/parser/pull/274) measured +0.9943% with the original 1% tolerance. Several refactor trials were rejected. This evidence establishes a migration problem, not an admitted component.

**Resolution.** §13.2 names the four immutable historical entries and their exact source, scores and lane. The general ceiling of 15 and prohibition on new suppressions under E-099 remain binding. Transport is admitted only after a first-party implementation is independently verified and released; the component retains all other gates.

### E-101 [MEDIUM] — README layout did not require a meaningful capability overview

The DevKit v1.14.2 README standard marks Overview and Features as optional.
A valid tutorial can therefore leave the reader unable to discover actual
capabilities. The NoSQL [first rewrite](https://github.com/KaririCode-PHP/nosql/blob/9d1ed44f8d6e8eadff8c52f369251229a7b3ec23/README.md)
and [capability-first revision](https://github.com/KaririCode-PHP/nosql/blob/21a8687894f35f58d336bd058a99ce09a8e15948/README.md)
describe the same runtime; the second identifies the three families, their
use cases, native operations and boundaries, with links to detailed guides.
DevKit v1.14.2 passed nine runnable documentation examples; three added
service-dependent examples were syntax-checked, not executed against servers.
Both revisions were unreleased when this erratum was written.

**Resolution.** §17.2 requires an adoption-oriented introduction, Overview
and Features for implemented libraries, concrete scenarios, evidence and
appropriate integration context. The runnable Usage and all existing limits
and gates stay, with two new exceptions: a placeholder needs only the title,
the tagline, Status and the license, and an unreleased library may leave
Usage out until its API settles. §29.3 makes the content of the README
part of G2, §29.4 keeps the reviewer's decision, which judges content
rather than length, and §33 gives the migration steps. The change adds a
documentation requirement, not an ARFA principle or an automated admission
claim. Tracked in
[#55](https://github.com/KaririCode-PHP/specification/issues/55).

### E-102 [MEDIUM] — Contract 3.0 retirement and declaration-only mutation

The owner approved Contract ADR-015 and ADR-016 on 2026-12-29 and then
authorized the narrowly scoped normative correction. Contract
[#63](https://github.com/KaririCode-PHP/contract/pull/63), commit
`59c6106648163be97e4ac171f3a6ea11a0d0b061`, retained the original
signatures; its CI reported fifteen Psalm `DeprecatedInterface`
diagnostics solely on members of the retired families. Contract
[#62](https://github.com/KaririCode-PHP/contract/pull/62), commit
`4a53cd99d4c9418063d6f06fea718ba712d6aeda`, tree
`a35a6e142cfc799ea911e24c9317ed9961fa6ad3`, removes the 21
types in addition to the previously deprecated four DI types. The
candidate passed 284 tests, 4,049 assertions and 85 executable
documentation examples. Its 68 interface source files leave no
implementation for Infection; the hosted mutation run reported
`No source code was executed by the test framework` and failed.
Neither run constitutes release admission.

**Resolution.** §32.4 defines the closed, one-time list of retired types
and requires verified consumer dispositions, the exact API delta and
upgrade guidance; the collection transition and ordinary compatibility
promise remain unchanged. §16.3 retires the suffixed logger rather than
introducing a duplicate abstraction. §§19.4 and 29.1 require exact
declaration-only structural proof before mutation is not applicable;
the empty campaign remains visible, is not given a score and is not
accepted on exit status alone. No other gate, threshold, source scope or
security control changes.

### E-103 [HIGH] — A release waited for the tool that ran its security gate

§24 named KaririCode Devkit as the implementation of the gate. It said
neither where a run that gates a release happens nor who decides on it, and
practice filled the gap with a pilot inside Devkit's own repository. A run
started only from a pull request there
([devkit#118](https://github.com/KaririCode-PHP/devkit/pull/118), closed
without a merge), so its branch took 57 commits from 2026-12-27 to
2026-12-29 to bind the exact candidates of other components, and a component
whose own checks had passed waited while that repository was busy. The pilot
also trusted too much. The program that recomputed the decision loaded the
classes of the PHAR that had written the record, so one defect could hide in
both, and the fail-closed suite, which is the candidate's own code, could
write to the receipt.

Neither changed a result. A verifier that shares no code with Devkit gives
the decision Devkit gave on the 63 receipts kept from the pilot, of 55
repositories, and on 20,000 random evidence documents that Devkit 1.15.0
wrote and decided, and each of the 63 holds the evidence whose digest its job
had printed before the suite ran. Nor does the gate need Devkit's repository.
The approved checks ran on a machine of the owner, with no commit anywhere
else: the candidate of `kariricode/contract` 2.17.4 got the reports of its
hosted run, a fixture that evaluates a request value failed, and a fixture
whose test attacks the receipt changed nothing (proof checklist C16 to C18).

**Resolution.** §24.7 separates the four parties: the specification sets the
rules and the verifier, the component publishes the receipt, the executor
runs the checks, and the owner approves the inputs and verifies the result.
It says how an executor is admitted, where a run may happen, that the
candidate's own code cannot write to the receipt, what a receipt holds, how
long it holds and what a release publishes, and this specification now owns
version 1.0 of the evidence document. The decision
belongs to `tools/verify_security_receipt.py`, whose cases CI runs. §24,
§24.4, §29.1, §29.3, §29.4, §32.1 and §32.2 refer to it, and §33 gives the
migration steps. No check, threshold, provider, pin or signature changes, a
missing or stale receipt stays `incomplete`, and no released version is
scanned again. Tracked in
[#58](https://github.com/KaririCode-PHP/specification/issues/58).

---

*KaririCode Specification **V4.12.0** — ARFA 1.3. Module: Changelog & Errata. Part of the KaririCode Specification V4.12.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
