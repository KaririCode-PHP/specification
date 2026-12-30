# KaririCode Specification V4.12.0 — Part VI — Process & Governance

> **KaririCode Specification V4.12.0 · ARFA 1.3** — §28–§33: The 18 Principles, Quality Gate and Record, PHP 8.4+, Ecosystem, Versioning, CI Hardening, Release Integrity and the Compatibility Promise, Migration. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 28. The 18 Principles (re-grounded)

**Classic SOLID + Clean Code (1–10):** Single Responsibility; Open/Closed; Liskov Substitution; Interface Segregation; Dependency Inversion; DRY; KISS; YAGNI; Separation of Concerns; Law of Demeter — *now operationalized as connascence locality (§15)*.

**Modern Best Practices (11–15):** Immutability by Default; Composition over Inheritance (GoF); Fail Fast — *for invariants; fail **closed** for security (§8)*; Type Safety over Runtime Checks — *strengthened to "make illegal states unrepresentable" (§6)*; Explicit over Implicit.

**ARFA-Specific (16–18):** Zero External Dependencies — *runtime business logic only; core crypto and dev tooling exempt (§20.4, §19.6)*; Protocol Independence (Hexagonal); Continuous Observability — *four correlated signals (§3 P5)*.

## 29. Quality Gate

Score is computed from automated checks, not self-assessment (E-006).

### 29.1 Automated verification

Each check keeps its Composer script name, so CI and a local run call the same thing. The script runs the KaririCode Devkit (`kcode`) command shown (E-048), with the toolchain pinned per §19.6 and the configuration committed at the repository root; Devkit 1.9.0 is the reference toolchain (E-070, E-078, E-093), and another runner conforms when the criteria hold.

| Check | Command (script → Devkit) | Pass criteria |
| --- | --- | --- |
| Static analysis | `composer phpstan` → `kcode run phpstan analyse` | `level: max` over `src` (`tests` and `phpstan-strict-rules` recommended); zero errors; no baseline; no inline override (`@phpstan-ignore`, `@var` on an expression, `assert()` or a cast written to silence a finding) unless a documented tool limitation, named beside it, requires it (§8.6) |
| Code style | `composer cs-check` → `kcode cs:fix --check` | PHP-CS-Fixer `@PER-CS3x0`, the newest numbered PER-CS set it ships (none exists for 3.1 yet; §25 settles any difference, and the deprecated name `@PER-CS3.0` is accepted while the tool keeps it); zero files to fix |
| Complexity | `composer complexity` → `kcode complexity`, plus PHPStan's cognitive-complexity rule | within budgets, counted per §13.1; legacy baseline per §13.2 |
| Algorithmic cost | `composer perf-audit` → `kcode perf:audit` | no finding of §13.3 outside the audit baseline, and no stale entry |
| Instruction counts | `composer perf-cachegrind` → `kcode perf:cachegrind` | every lane within the tolerance of its baseline (§13.4); required when the component states a performance number (§17.4) or is on the request path (§13.4) |
| Unit tests | `composer test` → `kcode test` | every suite passes with no failure, error, warning, notice, deprecation or risky test (`failOnRisky`, `failOnWarning`, `failOnNotice` and `failOnDeprecation` set in `phpunit.xml.dist`) |
| Coverage | `kcode test --coverage` (PCOV or Xdebug) | the floors of §19.5, read from the coverage report |
| Mutation | `composer mutation` → `kcode run infection` | MSI ≥ 80% and covered-code MSI ≥ 80% on domain (§19.4); legacy per §19.7 grace; the closed Contract 3.0 declaration-only proof in §19.4 (E-102) establishes non-applicability, not a passing MSI |
| Conformance | `composer test-conformance` → `kcode test --testsuite=conformance` | all rules pass (§29.2) |
| Type coverage | `composer psalm` → `kcode run psalm` | `errorLevel="1"`, zero errors, no baseline; an issue type is suppressed in `psalm.xml`, or a finding inline (`@psalm-suppress`, `@var` on an expression), only for a documented tool limitation |
| Security | `composer security` → `kcode security:scan` and `kcode secret:scan` | the gate of §24 ends `passed` (§24.1); for a release, decided from its receipt (§24.7) |

### 29.2 Conformance test rules

No serialization methods on domain objects; no `fromArray()`/setters on domain objects (reconstitution via Hydrator only, §9.2); no `Interface` suffix on capability interfaces (the sanctioned root contract of §16.3 is exempt and vendor `Psr\*` interfaces are ignored; `KaririCode\Contract\*` is held to the rule, E-088); no hooks on readonly properties or in readonly classes (§11); every backed property of a non-readonly VO is `readonly` (§5.2); no zero-argument `getX()` accessors or `setX()` mutators over stored state (§18); no `Manager`/`Helper`/`Util`; no name that contradicts its declaration: a question that does not return `bool`, a `getX()` or a conversion that returns `void`, a `setX()` that returns a value, a boolean-named property of another type, except a name an implemented vendor interface, a protocol or an external specification imposes, recorded with its reason (§18, E-089); every test method carries `#[Test]` and no `test` prefix (§19.8); no magic methods; no exceptions for expected validation/authz outcomes (use domain Result objects); every exception a `final` class built only by its named constructors, with a private constructor, one code and no named constructor that takes its text, and no method outside an exception's hierarchy that returns one (§8.4); no client-fault family on what a dependency answered, checked through `Category::of()` where a component calls a dependency (§8.4); no fail-open `catch` on security paths; no mutable `static`/global state; no primitive obsession on public APIs; inheritance depth ≤ 2; complexity within budgets; connascence across package APIs limited to Name/Type; every public type carries one tier and `@api` signatures expose only `@api` types (§32.3); all ADR/SPEC references intact.

### 29.3 Production-readiness gates

| Gate | Criteria | Automated |
| --- | --- | --- |
| G1 | All §29.1 checks pass | Yes |
| G2 | Docblocks meet C1–C5 (§17.1); the required documents and README sections exist, and the README of an implemented library meets the rules of §17.2; examples run (§17.3) | Partial (documents, links, anchors and examples automated; content reviewed) |
| G3 | No P0 in manual review | No |
| G4 | `arfa.level` **and** `asvs.level` declared | Yes |
| G5 | Zero known antipatterns (§18) | Yes |
| G6 | Security gate (§24) ends `passed` (§24.1), decided from the receipt of the exact revision (§24.7) | Yes |

A non-PHP documentation portal is admitted under §17.7; the component gates above remain binding on every PHP component. Its record includes the scope and applicability decision, not a fictitious PHP-component verdict.

### 29.4 Quality record  *(E-053)*

Each release carries `docs/quality/QD-V<spec>-COMPLIANCE.md` (`QD-V4120` for this version), written from measured runs:

- **Status:** PASS or FAIL of the automated gates (G1, G4, G5, G6), the date, the component version and the revision measured. The record is part of the tree, so it cannot hold the receipt of its own revision: for G6 it says where the release publishes it (§24.7).
- **Standards:** the Spec version and the ARFA and ASVS levels declared (§4).
- **Gates:** one row per §29.1 check with the command, the budget, the measured value and the result; accepted baselines are listed with their reasons. The instruction counts give each lane its count, its mode and the PHP version (§13.4).
- **Reproduction:** the CI run, or the evidence, that repeats the measurement.
- **Not automated:** what still needs a reviewer (the content criteria of G2, which are C1–C5 of §17.1, the README rules of §17.2 and whether each document serves its kind, §17.6; and G3), named as open until a reviewer decides, then with the decision, the reviewer, the date and the revision reviewed, and never scored (E-006). That revision is earlier than the commit that records it; a later change to what the reviewer judged needs a new decision.

For the separate portal profile of §17.7, the quality record lists the mandatory portal controls, their exact evidence and the explicitly approved applicability decisions instead of reporting non-existent PHP component gates or levels as passing. The record distinguishes readiness for artifact promotion from completed publication verification.

Machine evidence is optional and complements the record for PHP components; the independent control evidence of §17.7 remains mandatory for the portal: `kcode assure --evidence=<dir>`, given the revision, the source SHA-256 and the state, writes a summary that `kcode assure --verify` checks against a digest carried apart from it. A verified summary is not an approval, since it can record a failed or incomplete run, and its digest is a consistency check, not a signature (§24.4). That option does not cover the security receipt, which every release has (§24.7).

## 30. PHP 8.4+ Required Features

Property hooks (computed/validation only, non-readonly properties only); asymmetric visibility (Entities, Collecting Parameters); readonly classes (DPO/VO, never with hooks: compile error, §11); pure enums (default) and backed enums (external boundary); typed class constants; `array_find`/`any`/`all` over manual loops; constructor promotion; named arguments at 3+ params or ambiguous booleans; first-class callable syntax.

**Their cost in a hot path (E-081, E-082, E-092).** Two of these features cost what a loop over large data notices, so a hot path (§13.5) uses the older form: an array callback costs 35 to 50 ns per element, 2.3 to 8.7 times a `foreach` with OPcache and 4.1 to 20.8 times under the JIT, and a get hook costs 6.5 times the query method that computes the same value under the JIT (proof checklist B19, B20). Elsewhere they stay the default. One feature is cheaper than it looks: `\in_array()` on a literal array compiles to one hash lookup, so a set of literals reads as a set and costs no more than the comparisons it replaces (B25); on an array held in a variable or a property it scans.

## 31. Ecosystem Integration

- **Zero circular dependencies.** All inter-component coupling resolves through `kariricode/contract` (interface-only, zero runtime deps). Across a component's public API, only Connascence of Name/Type is allowed (§15).
- **`Contract` package** also provides the cross-cutting abstractions used by the rules above: the domain Result types (`Result\ValidationResult`, `SanitizationResult`, `TransformationResult`) and an *optional* functional `Result\Result` (§8.6); the `Exception\*` hierarchy (§8.4); `SerializableData`; the `Hydrator` contract (§9.2); `Clock`, `RandomBytes`, and `ContextStorage` (§12, §19.2).
- **Project structure:** `src/{Contract,ValueObject,Core,Configuration,Exception,Event,Integration,Provider}`, `tests/{Unit,Integration,Conformance}`, plus `composer.json`, `composer.lock`, `devkit.php`, `devkit.lock`, `phpunit.xml.dist`, `phpstan.neon`, `psalm.xml`, `.php-cs-fixer.dist.php`, `infection.json5` (or `infection.json.dist`), `tools/complexity-baseline.json`, the baselines of §13.3 and §13.4 when there are any, `README.md`, `SECURITY.md`, `LICENSE` and `docs/quality/`. The generated `.kcode/` (the provisioned toolchain) is not committed.
- **Accepted abbreviations** (do not expand; E-090): the forms used in three or more of the ecosystem's repositories, `id`, `ids`, `max`, `min`, `config`, `param`, `params`, `args`, `meta`, `info`, `ref`, `ns`, `col`, `db`, `doc`, `regex`, `expr`, `env`, `var`, `dir`, `auth`, `exec`, `sub`, `hex`, `prev`, `desc` and `eq`; `conn`, `cmd` and `ctx`; `i` and `j` for loop counters, `_` for an ignored value, `e` for a caught exception, and `a` and `b` for the two sides of a comparison. Every other word is written out (§16.0).

### 31.1 Component configuration  *(NEW, E-095)*

`kariricode/contract` defines what a `Configuration\ConfigProvider` returns and the layer its defaults take (SPEC-001 of that package). This section says what a component owes once an application configures it, through a provider or through its container.

- **Who declares configuration.** A component implements `ConfigProvider` when it relies on the builder to supply its defaults and to check the types of its keys. A component that turns its section into a typed settings object and refuses a wrong key there, or that is built from constructor arguments, declares none: a provider that only repeats those defaults is a second source for them.
- **One owner for each namespace.** A top-level key belongs to one component. A builder refuses a second provider of the same key.
- **One source for each default.** The code that reads a setting and `defaults()` take its default from the same constant or object. A test builds the component without any configuration and with the provider's defaults, and gets the same settings.
- **Absent is not wrong.** An absent optional setting or collaborator takes its default. A present one that is wrong is refused with a `Configuration` failure (§8.4): a value of another type, a value outside its closed set, or a container entry that is not the contract its identifier names. Falling back to the default there hides the operator's error, and the component runs with a behaviour nobody chose (§20).
- **What the refusal says.** It names the key or the identifier and the type it expects, and never the value (§23.6).
- **Secrets have no default.** A missing secret stops the build.
- **Three kinds of evidence, none of which stands for another.** *Declaration:* the namespace, the defaults and the schema of a provider agree, which a check of the provider alone decides. *Composition:* the component boots with the components it integrates with, from one configuration, which a test that runs them decides. *Infrastructure:* it works with a real server, which only a run against one decides. A record (§29.4) names the kind it holds.

## 32. Versioning & Release Governance

- **Semantic Versioning** for every component, over the API its docblocks declare (§32.3); this spec follows it (V4.1 → V4.2 = corrections absorbed into an additive minor).
- **Conventional Commits** for an automatable history and changelog.
- **Supply-chain integrity (A03:2025):** committed `composer.lock` and `devkit.lock`, a CycloneDX SBOM per release, signed tags, attested built artifacts, hardened CI (§32.1, §32.2), and dependency review on every change.

### 32.1 CI hardening  *(E-057)*

CI runs untrusted input (pull requests, dependencies, actions) next to the repository's credentials, so every workflow:

1. **Pins** each action and reusable workflow of another owner to a full commit SHA, with its release in a comment; a tag can be moved by its owner (CWE-829).
2. **Starts read-only:** `permissions: contents: read` at the workflow level, write scopes only on the job that needs them, never `write-all` (CWE-250).
3. **Does not persist credentials:** every checkout sets `persist-credentials: false`.
4. **Never runs pull-request code with the base repository's credentials:** no `pull_request_target` workflow checks out the pull request's code (CWE-829).
5. **Never expands untrusted context in a shell:** a value an outside contributor controls (titles, bodies, branch names, `github.head_ref`) reaches a `run:` step only through an environment variable, never through `${{ }}` inside the script (CWE-78).
6. **Bounds every job** with `timeout-minutes`, and cancels a superseded run of the same workflow and ref.
7. **Installs without running dependency code:** `composer install --no-scripts --no-plugins`, unless a documented step needs them, and audits the project lock and the toolchain lock (`composer audit --locked`, also with `--working-dir=.kcode`).
8. **Verifies what it downloads:** the `kcode` PHAR, or any tool fetched by URL, by its SHA-256 before it runs (CWE-494); tool versions are pinned in `devkit.php` and `devkit.lock`.

For the documentation-portal profile (§17.7), the dependency installation and audit in item 7 and the toolchain identity in item 8 refer to its actual declared lock and pinned tools. The remaining workflow controls are unchanged; a PHP component still follows the Composer requirements.

Where the gates run, in CI or in a local pre-push hook, is the project's choice, except for the security gate of a release (§24.7); a release is admitted only on a passing run of the exact revision it publishes (§32.2).

### 32.2 Release integrity  *(E-057)*

- **Tags.** A release is a signed tag (`git tag -s`) on the revision whose gates passed. A library is installed from its tag through Composer, so the signed tag is its release artifact.
- **Built artifacts** (a PHAR, an archive, an image) are published with a `sha256sum` checksum written by the job that built them, and with a build-provenance attestation: on GitHub, an artifact attestation, a SLSA provenance statement signed through Sigstore. Before publication the attestation is verified for these bytes and for the expected repository, revision, ref and workflow. A mismatch rejects the release; an input that cannot be verified leaves it unadmitted (`incomplete`, §24.1).
- **SBOM.** Every release has a CycloneDX 1.5 (or later) document generated from the locks (`kcode sbom`), with each component's scope (runtime, development, toolchain), the dependency graph and the licenses. A requirement that the locks do not resolve blocks the release.
- **Security receipt.** Every release publishes the receipt that decided its security gate (§24.7).
- **Limits.** A checksum shows that the bytes did not change after the build, not who built them; an attestation names the workflow run that built them from which revision, not that the source or the build is free of defects. This specification claims no SLSA level; GitHub documents that its artifact attestations alone provide SLSA v1.0 Build Level 2.

The reference implementation is `kcode security:release` of the reference toolchain (§29.1), which admits a built artifact on five controls: its checksum, its attestation, the `security:scan` evidence of its revision, the SBOM and the license review. Another implementation conforms when it checks the same five.

### 32.3 Compatibility promise  *(E-064)*

Semantic Versioning promises nothing until a component says what its public API is. A `public` keyword does not say it: a public class can be plumbing that another of the package's namespaces calls. The docblock of each public type says it, with one tier:

| Tier | Promise |
| --- | --- |
| `@api` | Covered: within a major version, a release does not remove or rename the type, a public method, a public property, a constant or an enum case; does not rename, reorder, retype or make required a parameter, nor narrow what it accepts; does not widen a return type or add an exception a method does not document; does not add a method to an interface. |
| `@experimental` | Public and documented, outside the promise: it may change in a minor release, and the CHANGELOG says how to upgrade. |
| `@internal` | Implementation, no promise: other packages do not use it, and Psalm reports a use from another namespace. |

- **Untagged.** A public type without a tier is a *candidate*: published, never promised. The portal labels it so.
- **Signatures.** A signature of an `@api` type (parameters, returns, public properties, parents) exposes only `@api` types and PHP's own; each exception is listed in the component's decision record, with its reason.
- **Deprecation.** An `@api` element is deprecated in a minor release with `@deprecated <version> <replacement>` in its docblock, a *Deprecated* entry in the CHANGELOG and an upgrade note. It keeps working until the next major release removes it, and at least one minor release separates the two. Deprecations raise no runtime notice; static analysis reports their uses (PHPStan with `phpstan/phpstan-deprecation-rules`, Psalm).
- **Statement.** The README's *Compatibility* section states the promise in a paragraph and links to the decision record that set it, with what the promise does not cover (message texts, performance, cache formats).

`kariricode/parser` ADR-019 is the model: three tiers on every type, the exclusions, deprecation, and a conformance test that every type has one tier and that stable signatures expose only `@api` types.

### 32.4 Closed Contract 3.0 retirement (E-102)

The maintainer authorizes the removal of the following exact 21 types in
`kariricode/contract` 3.0.0, **without requiring a further minor release
solely to mark these types deprecated**. The owner reports no external
users. That report is not proof of universal non-use. Contract ADR-015
and ADR-016 record the alternatives actually implemented in the ecosystem.
E-088's planned logger rename is superseded by retirement, not an alias.
No other package, type, member, version or compatibility promise is
covered by this one-time decision.

| Fully qualified retired type | Decision |
| --- | --- |
| `KaririCode\Contract\Logging\Behavioral\Configurable` | ADR-015 |
| `KaririCode\Contract\Logging\Behavioral\Loggable` | ADR-015 |
| `KaririCode\Contract\Logging\Behavioral\LoggerConfigurable` | ADR-015 |
| `KaririCode\Contract\Logging\LogFormatter` | ADR-015 |
| `KaririCode\Contract\Logging\LogHandler` | ADR-015 |
| `KaririCode\Contract\Logging\LogLevel` | ADR-015 |
| `KaririCode\Contract\Logging\LogProcessor` | ADR-015 |
| `KaririCode\Contract\Logging\LogRotator` | ADR-015 |
| `KaririCode\Contract\Logging\Logger` | ADR-015 |
| `KaririCode\Contract\Logging\LoggerExtendedInterface` | ADR-015 |
| `KaririCode\Contract\Logging\LoggingManager` | ADR-015 |
| `KaririCode\Contract\Logging\Structural\ContextAware` | ADR-015 |
| `KaririCode\Contract\Logging\Structural\FormatterAware` | ADR-015 |
| `KaririCode\Contract\Logging\Structural\HandlerAware` | ADR-015 |
| `KaririCode\Contract\Logging\Structural\LoggerAware` | ADR-015 |
| `KaririCode\Contract\Logging\Structural\ProcessorAware` | ADR-015 |
| `KaririCode\Contract\Processor\Attribute\BaseProcessorAttribute` | ADR-016 |
| `KaririCode\Contract\Processor\Attribute\CustomizableMessageAttribute` | ADR-016 |
| `KaririCode\Contract\Processor\Attribute\ProcessableAttribute` | ADR-016 |
| `KaririCode\Contract\Processor\ProcessingResult` | ADR-016 |
| `KaririCode\Contract\Processor\ValidatableProcessor` | ADR-016 |

Admission still requires the latest consumer inventory (source, tests,
examples, configuration and dependency constraints), explicit disposition
of every identified consumer, a review of any dynamic references that
cannot be resolved statically, an exact public API delta against immutable
previous-release snapshots, and upgrade guidance and CHANGELOG entries.
An unidentified or unreviewed reference blocks admission; the absence of
a search hit alone is insufficient. The separately deprecated DI
contracts and collection member migration remain governed by §32.3.
The former 2.x releases and their evidence remain immutable. All G1–G6
requirements remain applicable, with the closed §19.4 proof determining
mutation applicability only if the entire production scope is
declaration-only.

## 33. Migration from V4.11.1

*V4.12.0 is a minor: it says who runs the security gate, who decides it and what a run leaves behind (§24.7), so that a component waits for evidence of its own revision and for nothing in the repository of an executor (E-103). No check, threshold, provider, pin or signature changes. ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Receipts that exist (E-103).** The receipts written since KaririCode Devkit 1.15.0 already have the form of §24.7. They hold for their revisions, and no released version is scanned again.
2. **The run (E-103).** Run the approved checks for the next candidate in a place that meets §24.7, where the candidate's own tests run last and cannot write to the receipt. A commit, a pull request or a release in the repository of an executor is no longer a step of a component's release.
3. **The decision (E-103).** Decide with `tools/verify_security_receipt.py` from a checkout of the signed tag `v4.12.0` or later, and publish what §24.7 asks.
4. **Quality record.** Write `docs/quality/QD-V4120-COMPLIANCE.md` for the next release; for G6 it says where the release publishes the receipt (§29.4).
5. **The pilot.** Until 2026-12-29 the runs started from a branch of `KaririCode-PHP/devkit`, which still holds the approved configuration, policy and scripts. The owner moves them, unchanged, to a place that meets §24.7 before that branch is deleted.

### Migration from V4.11.0 (carried forward)

*V4.11.1 records only the Contract 3.0 retirement and declaration-only
proof (E-102). ARFA stays 1.3; no general compatibility or quality
threshold changes.*

1. Apply the closed retirement in §32.4, including the consumer inventory
   and historical-snapshot comparison.
2. Before assigning mutation applicability, prove the exact declaration-only
   production scope under §19.4 and retain raw results in the quality record.
3. Complete the unchanged general admission requirements.

### Migration from V4.10.x (carried forward)

*V4.11.0 is a minor: it makes the README of an implemented library show what the library can do before how to install it (§17.2), grounded in two revisions of the README of `kariricode/nosql` that document the same runtime (E-101). No gate is withdrawn and no threshold changes; a placeholder and an unreleased library owe less than V4.10.3 asked of them (§17.2). ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **README (E-101).** An implemented library writes the introduction, *Overview* and *Features* that §17.2 describes, from its public types and commands, its supported integrations and its guides, in the README and in its translation where there is one, before it declares `"spec": "4.12.0"`. On 2026-12-28, of the 60 implemented libraries whose repositories are not archived, 2 had both sections, 31 only *Overview*, 17 only *Features* and 10 neither (proof checklist F28).
2. **First screen (E-101).** Move release notes, gate results and links to quality records out of the introduction and *Status*, to *Conformance* or the CHANGELOG.
3. **Quality record.** Write `docs/quality/QD-V4110-COMPLIANCE.md` for the next release, with the reviewer's decision on the README under *Not automated* (§29.4).

### Migration from V4.9.0 (carried forward)

*V4.10.0 adds the documentation-portal profile (§17.7, E-097); no PHP component control is withdrawn and ARFA remains 1.3.*

1. **Portal scope.** Declare the owner-controlled profile, boundary, applicability and all mandatory controls. Do not switch a PHP component to the portal profile.
2. **Admission.** Use the reference toolchain when the profile is implemented; keep the portal unadmitted until the exact candidate and published bytes have the required evidence.
3. **Quality record.** Preserve the component record and apply the portal-specific record for its separate scope.

### Migration from V4.8.1 (carried forward)

*V4.9.0 is a minor: it says what a component owes its configuration (§31.1) and that a test does not copy a published type (§19.2). It is grounded in a review of the ecosystem's integrations with `kariricode/configurator` and in the lab that boots them together (proof checklist B29, E37, E38). No rule is withdrawn; ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Wrong configuration (E-095).** Look for each place that reads a setting or a container entry and falls back when its type is wrong; keep the fallback for an absent one and refuse the other with a `Configuration` failure. A configuration that the component accepted by ignoring it is refused from then on: the CHANGELOG says so, and §32.3 decides the version that carries it.
2. **Defaults (E-095).** Give each default one source and add the test of §31.1.
3. **Copied types (E-096).** Replace each copy of a type that a published KaririCode component declares by that component in `require-dev`.
4. **Quality record.** Write `docs/quality/QD-V490-COMPLIANCE.md` for the next release.

### Migration from V4.8.0 (carried forward)

*V4.8.1 is a patch: it changes no rule. Apply this step, then the carried-forward lists.*

1. **Toolchain (E-093).** Move to Devkit 1.9.0, which bundles the V4.8.0 manifest, reports `KC-PERF-004` to `KC-PERF-008` and checks the `hot-path:<lane>` entries of the complexity baseline; Devkit 1.8.0 checks against V4.6.0. Pin the PHAR by its SHA-256 (§32.1): `a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`, as its release publishes it.

### Migration from V4.7.x (carried forward)

*V4.8.0 is a minor: it measures what the readable forms of this specification cost and where that matters (§13.5), adds five rules of algorithmic cost (§13.3), asks a component on the request path for instruction lanes (§13.4), says how to choose a name (§16.0), forbids three names that contradict their declarations (§18), settles the suffix of `kariricode/contract` (§16.3), names tests one way (§19.8) and advises on conditions (§25). It is grounded in 23 preregistered experiments run on one machine and in the `src/` of 58 repositories (proof checklist B14 to B26, E29 to E36). No rule is withdrawn; ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **The request path (E-078).** A component on the request path adds benchmark lanes for its hot operations to `devkit.php` under `performance.benchmarks`, commits their baseline and runs `composer perf-cachegrind`, by its next minor release.
2. **Quadratic loops (E-080).** Fix each finding of `KC-PERF-004` to `KC-PERF-008`, or list it in the audit baseline with its reason. On 2026-12-17 the `src/` of the 58 repositories held 36 findings of `KC-PERF-007` in 11 of them and 3 of `KC-PERF-004` in 2 (proof checklist E29); `perf:audit` reports them since Devkit 1.9.0 (E-093).
3. **Hot paths (E-079).** A method kept above a budget for a hot path cites the lane in its ADR and gives its complexity-baseline entry the reason `hot-path:<lane>`; the other forms of §13.5 need no entry.
4. **Names (E-087 to E-089).** New names follow §16.0. Rename the 21 names that contradict their declarations and that nothing outside the component imposes, in the next major release when they belong to an `@api` type (§32.3) and at once otherwise; record beside the 16 imposed ones the interface, protocol or specification that imposes them (E32). `kariricode/contract` retires `LoggerExtendedInterface` in 3.0 under the closed decision of E-102, superseding the rename in E-088.
5. **Abbreviations (E-090).** New names use only the forms of §31; `ct`, `tx` and `sw`, which no repository uses, leave the list.
6. **Tests (E-091).** New test methods carry `#[Test]` and no `test` prefix; a test file is converted when it is next changed. 28 repositories lead with the prefix and 30 with the attribute (E35).
7. **Quality record.** Write `docs/quality/QD-V480-COMPLIANCE.md` for the next release.

### Migration from V4.6.x (carried forward)

*V4.7.0 is a minor: it states the shape of an exception class and the family it takes (§8.4), and counts an inline override of an analyser as a suppression (§29.1), grounded in `kariricode/exception`, `kariricode/contract`, ADR-001 and a survey of 26 component repositories (proof checklist B13, E23 to E28). No rule is withdrawn; ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **One class per failure (E-073).** Split each exception class whose named constructors take a text into one `final` class per failure; make its constructor private; move what a handler reads into typed properties. On 2026-12-17, 43 named constructors in 27 classes of 16 repositories took a text (proof checklist E23).
2. **Built at the throw site (E-074).** Replace each method outside an exception's hierarchy that returns an exception with a named constructor called where the exception is thrown; an adapter that maps a caught exception and chains it stays (§8.4). The survey found 9 such helpers in 5 repositories, besides 17 adapters, which stay (E24).
3. **Families (E-075, E-076).** Read each exception against the table of §8.4. An exception of a client-fault family that a dependency's answer raises moves to `Runtime`, `DeadlineExceeded` or `Configuration`; `kariricode/nosql`'s `UnexpectedReplyException`, a `Protocol`, is one (E25). `Category::of()` reads `Configuration` before every client fault, and `DeadlineExceeded` and `Runtime` before `Unauthenticated`, `PermissionDenied`, `NotFound`, `Protocol` and `Validation`, so a minor release adds the interface of the new family and keeps the base: the edge's answer changes, and a `catch` of the old base keeps working (ADR-002, decision 3). A `Conflict` or `ResourceExhausted` that should be `Runtime` waits for the next major, which also moves the others to their new base. A misuse stays `Configuration` (E26).
4. **Inline overrides (E-077).** Remove each `@phpstan-ignore`, `@psalm-suppress`, inline `@var`, `assert()` or cast that silences a finding, by fixing the type at its source (a typed return, a checked decode), or name beside it the tool limitation it works around; a type argument at `new`, which PHP cannot write, is one. The survey counted 156 inline `@var` tags before a statement, 45 `@psalm-suppress` and 1 `@phpstan-ignore` in the `src/` of 22 repositories (E28).
5. **Quality record.** Write `docs/quality/QD-V470-COMPLIANCE.md` for the next release.

### Migration from V4.6.0 (carried forward)

*V4.6.2 is a patch: it changes no rule. Apply this step, then the carried-forward lists.*

1. **Toolchain (E-070).** Move to Devkit 1.8.0, which bundles the V4.6.0 manifest; Devkit 1.7.0 checks against V4.5.0. Pin the PHAR by its SHA-256 (§32.1), and run `kcode spec:check`, `kcode docs:examples:run` and `kcode perf:audit` in CI. `spec:check` does not read the workflows or `devkit.lock`: check §32.1 and §19.6 in review (proof checklist E22).

### Migration from V4.5.0 (carried forward)

*V4.6.0 is a minor: it adds the algorithmic cost of §13.3 and the measured performance of §13.4, each implemented by KaririCode Devkit 1.7.0 and proved by measurement (proof checklist B9 to B11, E18 to E20). ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Algorithmic cost (E-067).** Run `kcode perf:audit`, as the Composer script `perf-audit`. Replace each finding with the remedy of its rule, or list it in the audit baseline with its reason; new code has none. On 2026-12-11 four components had findings: `kariricode/query` 6 and `kariricode/orm` 1 (`KC-PERF-002`), `kariricode/async` 1 and `kariricode/eventloop` 1 (`KC-PERF-003`) (proof checklist E20).
2. **Measured performance (E-068).** A component that states a performance number declares the benchmarks behind it under `performance.benchmarks` in `devkit.php`, commits the baseline that `kcode perf:cachegrind --update-baseline` writes after review, and runs `kcode perf:cachegrind`, as the Composer script `perf-cachegrind`, where Valgrind is installed. A time it states gives its mode, its samples and its statistic, and a claim of speed compares the times of one run (§13.4). On 2026-12-11 four components stated times in their README, and only `kariricode/parser` gated its instructions (proof checklist E21).
3. **Toolchain (E-069).** Move to Devkit 1.7.0, which runs both checks; `kcode docs:examples:run` (§17.3) exists since 1.6.0.
4. **Quality record.** Write `docs/quality/QD-V460-COMPLIANCE.md` for the next release, with the rows of the two new checks.

### Migration from V4.4.0 (carried forward)

*V4.5.0 is a minor: it turns §17 into the documentation standard and states what a version number promises (§32.3), grounded in what the components already write (proof checklist E14 to E17). No code rule changes. ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Examples (E-063).** Run `kcode docs:examples:run`. Make each failing example run, with the fixtures several examples share in `tests/Documentation/prelude.php`, or open it with `// illustrative` when it is a fragment. Give the example of each `@api` type a fenced `php` block.
2. **Tiers (E-064).** Tag every public type `@api`, `@experimental` or `@internal`, starting with the entry points; check that `@api` signatures expose only `@api` types; add the README's *Compatibility* section.
3. **README (E-062, E-066).** Keep *Usage* runnable; add *Limits*; give every number its measurement or remove it.
4. **Docblocks and fences (E-065).** Write C2–C5 as labelled paragraphs; give every code fence a language.
5. **Quality record.** Write `docs/quality/QD-V450-COMPLIANCE.md` for the next release, with the result of `kcode docs:examples:run`.

### Migration from V4.3.3 (carried forward)

*V4.4.0 is a minor: it adds controls and makes the gate's criteria exact, grounded in KaririCode Devkit 1.5.0 and in what most components already do (proof checklist E13, F9). ARFA stays 1.3. Apply these steps, then the carried-forward lists.*

1. **Gate commands and criteria (E-048, E-049).** Point each Composer script of §29.1 at its Devkit command. Set Psalm `errorLevel="1"` and remove PHPStan and Psalm baselines; move PHP-CS-Fixer to `@PER-CS3x0`; set `failOnRisky`, `failOnWarning`, `failOnNotice` and `failOnDeprecation` in `phpunit.xml.dist`; load the cognitive-complexity rule; compare coverage with the floors of §19.5; check the covered-code MSI.
2. **Toolchain lock (E-050).** Keep QA tools out of `require-dev`; run `kcode init --lock` and commit `devkit.lock`.
3. **Complexity baseline (E-051).** Give every entry of `tools/complexity-baseline.json` its reason, and drop entries that no longer breach.
4. **Documents (E-052, E-053, E-058).** Add the README *Conformance* section; write the quality record of the next release; complete `SECURITY.md` per §24.5.
5. **Security gate (E-054).** Run the checks of §24.2 under an owner policy at `medium` or stricter; delete `nosemgrep` markers, `@psalm-suppress` of `Tainted…` issues and any `.gitleaksignore`; treat `incomplete` as a failure.
6. **Code and configuration (E-055, E-056).** Remove every construct that §23.1, §23.3, §23.4, §23.8 and §23.9 forbid.
7. **CI and releases (E-057).** Add `timeout-minutes` to every job; install with `--no-scripts --no-plugins`; set `persist-credentials: false` on every checkout; verify the `kcode` PHAR by SHA-256; sign release tags; publish built artifacts with a checksum, a verified attestation and an SBOM.
8. **Command-line output (E-059).** Components with a CLI add `--json` and the exit statuses 0, 1 and 2.
9. **ARFA levels (E-060).** Keep the declared number: level 1 still means Core and level 2 Reactive, so the 18 components at level 1 and `kariricode/async` at level 2 keep theirs. A component that needs worker mode, streaming or adaptation across requests declares 3.

### Migration from V4.3.2 (carried forward)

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

*KaririCode Specification **V4.12.0** — ARFA 1.3. Module: Part VI — Process & Governance. Part of the KaririCode Specification V4.12.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
