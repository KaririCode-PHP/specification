# Changelog

All notable changes to the KaririCode Specification are recorded here at a high
level. The **full, normative errata** (with method and resolution for every
correction, `E-001 … E-103`) live in [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md).

This project adheres to [Semantic Versioning](https://semver.org). ARFA (the
architecture) versions independently of the Spec; it is currently **1.3**.

## [4.12.0] — 2026-12-30

### Specification (erratum E-103)

- **E-103:** §24.7 separates who runs the security gate from who decides it. KaririCode Devkit stays the reference executor and has no authority over a release: a component waits for evidence of its own revision, and never for a release, a branch or a pull request of an executor. The section defines the receipt a run leaves, version 1.0 of its evidence document, where a run may happen, how long a receipt holds and what a release publishes. The fail-closed suite, which is the candidate's own code, can no longer write to the receipt. No check, threshold, provider, pin or signature changes, and no released version is scanned again. ARFA stays 1.3.
- `tools/verify_security_receipt.py` decides the gate from a receipt. It shares no code with an executor and trusts no verdict that a receipt states.

### Repository

- CI runs `tools/test_security_receipt.py`: evidence documents that Devkit 1.15.0 wrote and decided, and receipts that are passed, failed, incomplete, stale and tampered.
- `manifest.json` lists the files of a receipt in `rules.security.receiptFiles`.

## [4.11.1] — 2026-12-29

### Specification (erratum E-102)

- **E-102:** resolve the closed, owner-authorized Contract 3.0 retirement
  of the 21 named legacy logging and processor declarations; E-088 names
  the retirement instead of a new logger alias. The ordinary compatibility
  promise and collection transition remain unchanged.
- For the Contract 3.0 declaration-only candidate, require proof of a complete
  production source inventory with no executable implementation before mutation
  is declared not applicable. No mutation score is invented, no executable
  code is excluded and all other admission controls remain.

## [4.11.0] — 2026-12-28

### Specification (erratum E-101)

- **E-101:** §17.2 requires capability-first READMEs for implemented libraries: a short introduction, *Overview* and *Features*, with concrete use cases, verified public API examples, integration boundaries, and links to guides and reference instead of their text. It says what an implemented library is, and what the README of a placeholder and of unreleased code needs. §29.3 makes these rules part of G2, a manual review, and §29.4 keeps the reviewer's decision in the quality record. §33 has the migration steps. No gate is withdrawn, no threshold changes, and ARFA stays 1.3.
- `manifest.json` lists the two sections apart, in `rules.documentation.readmeSectionsOfImplementedLibraries`; `readmeSections` keeps the ones that the README of every released component has.

## [4.10.3] — 2026-12-27

### Repository

- Package the experimental ARFA requirements and evidence crosswalk introduced by PR #43, including fail-closed catalog validation. The catalog is not normative and makes no conformance claims.
- Update the pinned setup-php action to 2.41.0 in the specification and fluency workflows (PR #46).
- No change to normative requirements, ARFA 1.3 or E-100.

## [4.10.2] — 2026-12-27

### Specification (erratum E-100)

- **E-100:** define the one-time, signed-source-bound transport of four existing Parser cognitive exceptions, retaining all numerical, performance and admission rules.

## [4.10.1] — 2026-12-26

### Specification (erratum E-099)

- **E-099:** §13.1 fixes the numerical cognitive-complexity reference at 1.3.0 and requires differential evidence before migrating the abandoned analyser; the ceiling of 15, separate nesting budget and existing independent checks are preserved.

## [4.10.0] — 2026-12-26

### Specification (errata E-097, E-098)

- **E-097:** §17.7 defines the owner-governed non-PHP documentation-portal profile, mandatory controls and exact-evidence admission. Existing PHP component controls and ARFA 1.3 are unchanged.
- **E-098:** §24.2 permits an explicitly owner-selected, separately admitted OpenGrep backend for the same code and configuration controls; no implicit substitution, dropped findings or reduced scope.

## [4.9.0] — 2026-12-21

### Specification (errata E-095, E-096)

- **E-095:** §31.1, component configuration: who declares it, one owner for each namespace, one source for each default, a wrong value refused and an absent one defaulted, no value in the refusal, no default for a secret, and three kinds of evidence (declaration, composition, infrastructure) that do not stand for each other.
- **E-096:** §19.2, a test never declares a type that another KaririCode component publishes.
- Grounded in a review of the integrations with `kariricode/configurator` over the 39 packages Packagist serves (proof checklist B29, E37, E38). ARFA remains at 1.3.

### Repository

- SECURITY.md: private vulnerability reports go to `security@kariricode.org`, and a "Policy boundaries" section states what the policy covers. The tag v4.8.2 (2026-12-20) carried only this change and has no package: its `VERSION` stayed 4.8.1, which the release workflow refuses.

## [4.8.1] — 2026-12-17

### Specification (errata E-093, E-094)

- **E-093:** KaririCode Devkit 1.9.0 is the reference toolchain: it bundles the V4.8.0 manifest, reports `KC-PERF-004` to `KC-PERF-008`, runs the proofs of the eight rules of §13.3 in its CI and accepts a complexity-baseline entry kept for a hot path only while `devkit.php` declares its lane (§13.5). `v4.7.0` and `v4.8.0` are signed tags. Proof checklist F20 is closed for §13.3 and §13.5, and what Devkit does not check yet is F22. No rule changes.
- **E-094:** a proof workload reads what its form builds (§13.3): in Devkit's first proof of `KC-PERF-008`, OPcache removed the union of a map nothing read. No rule changes.

## [4.8.0] — 2026-12-17

### Specification (errata E-078 … E-092)

Grounded in 23 experiments of [`KaririCode-PHP/examples`](https://github.com/KaririCode-PHP/examples/tree/main/spec-experiments), each preregistered and run on one machine, and in the `src/` of 58 repositories; the proof checklist records each measurement (B14 to B26, E29 to E36).

- **E-078:** a component on the request path keeps its speed with instruction lanes (§13.4), whether or not it states a number: on a shared runner a time check for a 2% regression raised false alarms in 28 to 30% of its decisions and caught the regression in 50 to 70%, while the instruction gate decided every case. §29.1 names Devkit 1.8.0.
- **E-079:** §13.5, measured hot paths. In a loop a benchmark lane measures, a method may stay above a budget when splitting it would add a call per item (about 10 ns with OPcache, 4 ns under the JIT), with the reason `hot-path:<lane>` in the complexity baseline; §13.5 lists the forms such a loop prefers, with their costs.
- **E-080:** §13.3 adds `KC-PERF-004` to `KC-PERF-008`, five quadratic loops proved by §13.3's method: `array_unshift()`, `in_array()` over `array_keys()`, `array_splice($a, 0, 1)`, `$a = [...$a, $x]` (36 findings in 11 repositories) and `$a = $a + [...]`.
- **E-081 to E-086:** the measured price of the readable forms, with the norms kept: array callbacks (§30), getters and get hooks (§18, §30), types (§1), immutable updates and withers (§1.1, §5.2), thrown failures and `zend.exception_ignore_args` (§8.1), both complexity budgets (§13) and value objects (§6).
- **E-087:** §16.0, how to choose a name: the concepts, one word per concept, the grammar of the kind; §16.1 adds verbs in the third person and adjectives as predicates.
- **E-088:** `kariricode/contract` follows the no-suffix rule; `ExceptionInterface` stays the sanctioned root contract (proof checklist F3 closed).
- **E-089:** three names that contradict their declarations are antipatterns (§18) checked by §29.2, with imposed names exempt.
- **E-090:** §31 lists the abbreviations in use.
- **E-091:** §19.8, tests carry `#[Test]` and a behaviour name.
- **E-092:** §25 advises on conditions that join several tests, with the cost of each way to name one.
- The proposed ARFA performance erratum gains the measured cost of a transition and of full retention. ARFA remains at 1.3.

## [4.7.0] — 2026-12-17

### Specification (errata E-073 … E-077)

- **E-073:** §8.4 states the shape of an exception class: one `final` class per failure, on the base of its family; a private constructor that fixes the code; one named constructor per rule, with a fixed text and no parameter that carries text; the failure's data in typed `readonly` properties. The examples of §5.2, §5.3, §7, §8.5 and §25 throw through a named constructor instead of writing the message at the throw site.
- **E-074:** an exception is built where it is thrown. PHP records the line where an exception is created, so a helper outside the exception's hierarchy reports its own line for every failure it builds; an adapter that maps and chains a caught exception at the PSR boundary is not one.
- **E-075:** §8.4 lists the eight families and three subfamilies of `kariricode/contract` 2.14 and chooses the family by who can fix the failure, since each family is the answer every edge gives (ADR-001). A component raises no client fault for what a dependency answered: a malformed reply is `Runtime`, a refusal of the component's own credentials `Configuration`, a server out of capacity `Runtime`.
- **E-076:** a misuse of a component's API is `Configuration`, as the ecosystem's six `*MisuseException` classes are; a family of its own is an open decision (proof checklist F17).
- **E-077:** an inline override of an analyser (`@phpstan-ignore`, `@psalm-suppress`, an `@var` on an expression, an `assert()` or a cast that silences a finding) is a suppression, allowed only for a documented tool limitation named beside it (§29.1).
- §18 lists four antipatterns, §29.2 checks the shape and the families, and §33 says how a component migrates, a released exception included. ARFA remains at 1.3.

## [4.6.2] — 2026-12-15

### Specification (erratum E-072)

- Correct PHP DPO examples and check their attributes with the KaririCode engines. ARFA remains at 1.3.

## [4.6.1] — 2026-12-12

### Specification (errata E-070, E-071)

- **E-070:** KaririCode Devkit 1.8.0 is the reference toolchain: Devkit 1.7.0 bundles the V4.5.0 manifest, and 1.8.0 the V4.6.0 one, so only 1.8.0 checks a component against V4.6.0. `v4.6.0` is a signed tag (proof checklist F8 closed). No rule changes.
- **E-071:** §4 states the timestamp precision a PHP implementation of ARFA meets: the nanoseconds since the Unix epoch at the precision of the wall clock PHP reads, microseconds, never a monotonic clock in its place. An accepted deviation of the platform from ARFA 1.3, section 4.2.1; no ARFA change.

## [4.6.0] — 2026-12-11

### Specification (errata E-067 … E-069)

- **E-067:** §13.3, algorithmic cost. Three loops whose instructions grow with the square of their data are rules, each with its remedy: `KC-PERF-001`, `in_array()` or `array_search()` on an array the loop appends to; `KC-PERF-002`, an array rebuilt by `array_merge()` on each iteration; `KC-PERF-003`, a queue drained by `array_shift()`. A form becomes a rule only with a proof: counted at n, 2n and 4n without OPcache, with OPcache and with the JIT, each doubling multiplies the flagged form's instructions by at least 2^1.8 and the remedy's by at most 2^1.2. Legacy findings go to a baseline that only shrinks. §29.1 adds `kcode perf:audit`.
- **E-068:** §13.4, measured performance. A performance number is the time or the instructions some work costs, in a named mode, from a run that proves it was not instrumented, measured as `kariricode/parser` measures its parse. The instructions of a steady pass under Valgrind's Cachegrind are gated against a reviewed baseline with a tolerance of 1%, and a lane that cannot be decided does not pass; a claim of speed rests on times compared within one run, never on instruction counts. A component that states a performance number runs the gate, `kcode perf:cachegrind` (§29.1); §17.4 points performance claims at §13.4.
- **E-069:** KaririCode Devkit 1.7.0 is the reference toolchain; `kcode docs:examples:run` was released in 1.6.0 (proof checklist F11 closed), and `v4.4.0` and `v4.5.0` are signed tags.

### Repository

- `manifest.json` gains `rules.performance`: the rules of §13.3 with their proof thresholds and baseline, and the instruction gate of §13.4 with its modes and tolerance, read from the text by `tools/manifest.py`.

## [4.5.0] — 2026-12-11

### Specification (errata E-062 … E-066)

- **E-062:** §17 becomes the documentation standard: the four kinds of document (tutorial, how-to guide, reference, explanation, after Diátaxis), where each lives and which are required; the README gains *Limits* and *Compatibility* sections.
- **E-063:** examples run. Every PHP example of the README, of `docs/` and of a fenced docblock block runs after the autoloader and an optional `tests/Documentation/prelude.php`, with assertions on; a fragment opens with `// illustrative` and is not run; decision records are exempt (§17.3). The check is `kcode docs:examples:run`, in Devkit's next release.
- **E-064:** §32.3 states what a version number promises: one tier per public type (`@api`, `@experimental`, `@internal`), `@api` signatures exposing only `@api` types, deprecation with a minor release of notice; §29.2 checks the tiers.
- **E-065:** C2–C5 are written as the labelled paragraphs 18 of the 20 components already use, and documentation is written for people and tools alike: a lead paragraph, fences with a language, references by identifier, diagrams as text (§17.1, §17.5).
- **E-066:** a number names its measurement; a claim can be checked or is not made; the README declares the component's limits (§17.4).

### Repository

- `manifest.json` gains `rules.documentation` (the labels of §17.1, the four kinds, the example rules of §17.3, the README sections) and `rules.compatibility` (the tiers of §32.3), read from the text by `tools/manifest.py`.

## [4.4.0] — 2026-12-10

### Specification (errata E-048 … E-061)

- **E-054 (high):** the security gate fails closed. A check ends `passed`, `failed` or `incomplete`, and incomplete never passes; an ungraded finding blocks; nothing in the scanned code can suppress a finding; tools are pinned by SHA-256; evidence is bound to the revision and verified by recomputing the decision (§24.1–§24.4).
- **E-057 (high):** CI hardening (§32.1) and release integrity (§32.2): SHA-pinned actions, read-only tokens, no persisted credentials, no `pull_request_target` checkout, no untrusted context in `run:`, job timeouts, installs without scripts or plugins, both locks audited, the downloaded toolchain verified; signed tags, checksums, a verified build-provenance attestation and a CycloneDX SBOM.
- **E-048, E-049:** §29.1 names the KaririCode Devkit command behind each Composer script and exact criteria: PHPStan `level: max` and Psalm `errorLevel="1"` without baselines, `@PER-CS3x0`, tests that fail on warnings, notices, deprecations and risky tests, a coverage row, covered-code MSI.
- **E-050:** the QA toolchain stays out of `require-dev`, pinned by `devkit.php` and the committed `devkit.lock`, and audited like the runtime lock.
- **E-051:** how the complexity budgets are counted (a `match` counts once; the Parameter Object's own constructor is exempt) and a legacy baseline that only shrinks.
- **E-052, E-053:** what the documentation gate checks, the README *Conformance* section, and the quality record `docs/quality/QD-V<spec>-COMPLIANCE.md` (§29.4).
- **E-055, E-056:** prohibitions a tool can check, with CWE ids (SQL concatenation, dynamic `eval()`, fast password digests, ECB, predictable tokens, disabled TLS verification, unrestricted `unserialize()`); XML without entity substitution (§23.8); forbidden settings in `php.ini`, `composer.json` and Dockerfiles (§23.9).
- **E-058:** what `SECURITY.md` holds (§24.5) and how a reported vulnerability is handled (§24.6, after ISO/IEC 30111 and 29147).
- **E-059:** machine-readable output and the exit statuses 0, 1 and 2 (§26).
- **E-060:** §4 follows ARFA 1.3's three conformance levels (Core, Reactive, Full); no component changes its declared level.
- **E-061:** §3 uses ARFA 1.3's principle names (P3 Metric-Driven Adaptive Control, P4 Protocol Independence) and formulas; profiling and the budgeted adaptive loop are KaririCode requirements beyond ARFA.

### Repository

- Published at github.com/KaririCode-PHP/specification; `spec-ci` ran green on its first push, closing proof-checklist item F1.
- `tools/verify.py` also checks the errata range the CHANGELOG introduction advertises: it said `E-001 … E-039` while the errata ran to E-047.
- CI: every job has a timeout (§32.1).
- `manifest.json`, written by `tools/manifest.py` from the text and checked by `tools/verify.py`, gives tools the versions, document hashes and rules; the `release` workflow turns a signed tag into an attested GitHub Release.
- The ARFA 1.3 text is kept in `arfa/`, byte for byte as released; it versions on its own and is not part of this release.

## [4.3.3] — 2026-09-30

### Specification (errata E-040 … E-047)

- **E-040 (critical):** property hooks are forbidden on readonly properties, and the two examples that relied on them did not compile on PHP 8.4 or 8.5. Value objects expose derived values as query methods, or use an alternative, conformance-checked form.
- **E-041 (high):** hydrators write with `setRawValue()` and skip virtual properties, because `setValue()` and bound closures re-ran `set` hooks.
- **E-042:** `ValidationResult` is named as a Collecting Parameter and uses PHP 8.4 interface properties.
- **E-043:** corrected the PHP-FIG rationale in §16.3 and recorded the open naming decision (Configurator ADR-007).
- **E-044 … E-047:** `spec` composer key; NIST SP 800-63-4 and PER-CS 3.1 pinned; the spec's own formatting made PER-CS 3.1 conformant; no PII in exception messages.

### Repository

- CI: fixed the markdownlint glob (a YAML comment had become part of it); all Markdown is linted, including `spec/`.
- CI: new `php-examples` job compiles, links and loads every PHP example on PHP 8.4 and 8.5 (`tools/php_snippets.py`).
- CI: actions pinned to full commit SHAs with `persist-credentials: false`; Dependabot proposes updates after a seven-day cooldown.
- `tools/verify.py` runs on Python 3.9+ (it required 3.12) and now checks version consistency across files, `§N.M` and `E-NNN` references, errata contiguity, accessors, `fn (` spacing and hooks in readonly classes.
- `LICENSE` restored to the canonical MIT text; `.editorconfig` comments moved to their own lines; e-mail addresses wrapped for Markdown.
- Release tags are signed (§32); `v4.3.2` was not.

## [4.3.2] — 2026-05-29

- **ARFA-1.3 errata made binding** (E-038, E-039): completed the P5 formal
  definition (four signals incl. profiling) and corrected the provenance claim;
  added an architecture-level ARFA changelog (§3.1). **ARFA stays 1.3** — no
  principle added/removed/redefined.
- Reorganized into a **modular, single-versioned set** under `spec/`.

## [4.3.1] — 2026-05-29

- Closed the three gaps found by the proof-checklist: `Interface`-suffix carve-out
  for base contracts (E-035), `find()`/`get()` labelled a RECOMMENDED convention
  (E-036), removed an unsupported performance figure (E-037).

## [4.3.0] — 2026-05-29

- **Error model realigned** to the ecosystem's hybrid — domain Result objects +
  `Contract\Exception\*`, fail-fast state-guards with `canX()`, monad demoted to
  optional (E-032). **Reconstitution** codified via Data Mapper / Hydrator (E-033).
  Fixed an example contradiction (E-034).

## [4.2.0] — 2026-05-29

- Added the **Concurrency & State Safety** (§12) and **Testing Standard** (§19)
  modules; fixed two compile-breaking examples and re-anchored "DPO"; adopted PER
  Coding Style; dev tooling exempted from zero-dependency (E-023 … E-031).

## [4.1.0] — 2026-05-29

- **Deep revision**: literature grounding, security layer (OWASP ASVS 5.0 / Top
  10:2025), connascence, complexity budgets, aesthetics + UI tokens (E-013 … E-022).

## [4.0.0] — 2026-02

- First V4 release under **ARFA 1.3**: resolved twelve errata from ARFA 1.2,
  introduced conformance levels, type taxonomy, serialization policy (E-001 … E-012).

[4.4.0]: spec/07-Changelog-and-Errata.md
[4.3.3]: spec/07-Changelog-and-Errata.md
[4.3.2]: spec/07-Changelog-and-Errata.md
[4.3.1]: spec/07-Changelog-and-Errata.md
[4.3.0]: spec/07-Changelog-and-Errata.md
[4.2.0]: spec/07-Changelog-and-Errata.md
[4.1.0]: spec/07-Changelog-and-Errata.md
[4.0.0]: spec/07-Changelog-and-Errata.md
