# KaririCode Specification V4.7.0 — Proof Checklist

> **KaririCode Specification V4.7.0 · ARFA 1.3** — Module 08: how this version was verified, with which tool, and what remains open. An all-green badge would itself be suspect (§29, E-006), so the residual is stated plainly.

---

**Legend:** ✅ PROVEN (tool run, recorded here) · 🔎 VERIFIED-EXT (authoritative source) · 🧩 GROUNDED (KaririCode's real code) · ⚖️ JUDGMENT (literature-backed stance) · ⚠️ OPEN (honest residual).

## Tools used for this version

**V4.7.0.** `tools/verify.py` and `tools/manifest.py` (Python 3.13); `tools/php_snippets.py` on PHP 8.4.28; markdownlint-cli2 0.23.2. Row B13 ran a probe on PHP 8.4.28. Rows E23 to E28 read the `src/` of 26 KaririCode-PHP repositories at their default branches on 2026-12-17 with a Python script over `git show` (async, async-primitives, cache, circuit-breaker, configurator, container, contract, data-structure, database, dependency-injection, devkit, dotenv, error-handling, event-dispatcher, eventloop, exception, framework, logging, nosql, observability, queue, rate-limiter, runtime, serializer, template, tenancy), and ran `kariricode/exception` 2.1.11 and the `CircuitBreakerConfig` of `kariricode/circuit-breaker`, as its default branch has it (`c6ac1c2`), on the exceptions of `kariricode/redis`. Six PHP examples changed (A5).

**V4.6.1.** `tools/verify.py` and `tools/manifest.py` (Python 3.12); GitHub's verification of the `v4.6.0` tag object (`b81c41e`, verified, reason `valid`); KaririCode Devkit 1.8.0 (`kcode.phar`, SHA-256 `ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`, as its release publishes it) run with `spec:check` and `perf:audit` over the 49 KaririCode-PHP libraries at their default branches on 2026-12-11, with the workflows, `composer.json` and `devkit.lock` read by a Python script. No PHP example changed (A0).

**V4.6.0.** `tools/verify.py` and `tools/manifest.py` (Python 3.12), with controlled mutations for the new manifest rules; `tools/php_snippets.py` on PHP 8.4.21; markdownlint-cli2 0.23.2. Rows B9 to B11 ran `tests/performance-proof.php` of KaririCode Devkit 1.7.0 with Valgrind 3.22.0 on PHP 8.4.21 (Linux), and Devkit's CI repeats that proof on every push (its job `Performance Rule Proof`); B12 ran the same PHP with PCOV loaded. The survey behind E20 ran Devkit 1.7.0's scanner over the `src/` of 51 repositories at their default branches on 2026-12-11. No PHP example changed (A0).

**V4.5.0.** `tools/verify.py` and `tools/manifest.py` (Python 3.13), with controlled mutations for the new manifest rules; markdownlint-cli2 0.23.2. The survey behind section E's *(V4.5.0)* rows counted declarations, docblock labels and tiers with PHP 8.3.6's tokenizer (`PhpToken::tokenize`), and Markdown fences, headings and documents with a Python script, over the twenty component repositories at their default branches on 2026-12-11. No PHP example changed (A0).

**V4.4.0.** `tools/verify.py` (Python 3), with controlled mutations for its new check; markdownlint-cli2 0.23.2; actionlint 1.7.12 and zizmor 1.33.1 (offline audits, pedantic persona) on the changed workflow; cffconvert 2.0.0 on `CITATION.cff`. No PHP example changed (A0), so the compile runs of V4.3.3 stand, and GitHub's runners repeated them on PHP 8.4 and 8.5 at the first push (C11). The rows marked *(V4.4.0)* in section E were checked against KaririCode Devkit 1.5.0 (commit `a1ed513`) and the twenty component repositories as cloned on 2026-12-10.

**V4.3.3, carried forward.** PHP **8.4.23** and **8.5.8** (`php -l` plus execution, through `tools/php_snippets.py`); PHP-CS-Fixer 3.95.27 (`@PER-CS`); markdownlint-cli2 0.23.2, the version bundled by the pinned CI action; actionlint 1.7.12; zizmor 1.30.1; cffconvert 2.0.0; the EditorConfig cores for Python and JavaScript (3.0.2); Python 3.9 to 3.13 (through uv) for `tools/verify.py`.

Sections A to E record what V4.3.3 verified; the historical byte comparison in A0 ends at V4.6.1. E-072 changes one PHP example in the specification and adds two companion examples for ARFA; E-073 changes six. Rows marked *(V4.4.0)*, *(V4.5.0)*, *(V4.6.0)*, *(V4.6.1)* or *(V4.7.0)* were added by that version.

## A. PHP examples: compiled, not just read

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
| A0 | *(V4.4.0, V4.5.0, V4.6.0, V4.6.1)* The 14 PHP examples are byte-identical to V4.3.3 | the `php` blocks of the four versions, compared | ✅ |
| A1 | All 14 PHP examples compile, link and load without a warning on PHP 8.4.23 and 8.5.8 | `tools/php_snippets.py`, also run by CI | ✅ |
| A2 | Two V4.3.2 examples (§5.2, §8.2) did not compile: *"Hooked properties cannot be readonly"* | `php -l` on both versions; fixed by E-040 | ✅ |
| A3 | The §8.2 implementation links against the interface the spec itself defines | autoloading between examples in `tools/php_snippets.py` | ✅ |
| A4 | The spec's PHP follows PER Coding Style | PHP-CS-Fixer `@PER-CS`: `fn (` and the missing blank line after `namespace` were real and are fixed (E-046). Its one remaining suggestion, removing the blank line between attributed parameters, is allowed by PER-CS 3.1 (section 12.2); the tool implements 3.0 | ✅ / ⚖️ |
| A5 | *(V4.7.0)* The six examples that threw with the message at the throw site, or an SPL exception without a family, throw through a named constructor (§5.2 twice, §5.3, §7, §8.5, §25), and all 14 examples still compile, link and load | `tools/php_snippets.py` on PHP 8.4.28; CI repeats it on PHP 8.4 and 8.5 | ✅ |

## B. Runtime behavior behind the rules (PHP 8.4.23 and 8.5.8)

| # | Rule | Observed | Verdict |
| --- | --- | --- | --- |
| B1 | Both VO forms are immutable (§5.2) | writes throw `Error` (readonly property; virtual get-only property) | ✅ |
| B2 | `setValue()` runs `set` hooks (§9.2) | legacy row rejected by the hook | ✅ |
| B3 | Scope-bound closures run `set` hooks (§9.2) | legacy row rejected by the hook | ✅ |
| B4 | `setRawValue()` bypasses `set` hooks (§9.2) | legacy value stored | ✅ |
| B5 | `setRawValue()` initializes a `readonly` property from outside its class | value stored | ✅ |
| B6 | A `readonly` property cannot be re-initialized through Reflection, so refresh builds a new instance | `Error` | ✅ |
| B7 | `setRawValue()` on a virtual property throws, so hydrators skip `isVirtual()` | `Error` | ✅ |
| B8 | `private(set)` blocks external writes; the report satisfies the interface properties (§8.2) | `Error`; class links | ✅ |
| B9 | *(V4.6.0)* `KC-PERF-001` (§13.3): an `in_array()` or `array_search()` of an array the loop appends to grows quadratically; the remedy, keys tested with `isset()`, linearly | Devkit 1.7.0 `tests/performance-proof.php` on PHP 8.4.21 with Valgrind 3.22.0: 3 variants in `plain`, `opcache` and `jit`, n = 1,000 flagged and 8,000 remedy; exponents 1.959 to 1.995 flagged, 0.945 to 1.000 remedy | ✅ |
| B10 | *(V4.6.0)* `KC-PERF-002` (§13.3): an array rebuilt by `array_merge()` on each iteration grows quadratically; merging the parts once, linearly | same run: 3 variants; exponents 1.932 to 1.984 flagged, 0.972 to 1.011 remedy | ✅ |
| B11 | *(V4.6.0)* `KC-PERF-003` (§13.3): a queue drained by `array_shift()` grows quadratically; an index that moves forward, linearly | same run: 4 variants; exponents 1.939 to 1.994 flagged, 0.995 to 1.000 remedy | ✅ |
| B12 | *(V4.6.0)* An enabled PCOV turns the JIT off with no more than a startup warning (§13.4) | PHP 8.4.21 with PCOV loaded, OPcache and `opcache.jit=tracing`: with `pcov.enabled=1`, the warning "JIT is incompatible with third party extensions that override zend_execute_ex(). JIT disabled." and `opcache_get_status()['jit']['on']` false; with `pcov.enabled=0`, true | ✅ |
| B13 | *(V4.7.0)* PHP records the line where an exception object is created, not the line of its `throw` (§8.4, E-074) | a probe on PHP 8.4.28: two methods that throw what one private helper built both report the helper's line; the PHP manual, `Exception::getLine()`: the line number where the exception was created | ✅ |

## C. Repository and CI: audited with specialized tools

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
| C1 | Every Markdown file, `spec/` included, passes markdownlint with the repository config | markdownlint-cli2 0.23.2: 0 violations (V4.3.2: 242 as CI ran it) | ✅ |
| C2 | The workflow is well-formed | actionlint: no findings | ✅ |
| C3 | The workflow follows supply-chain hardening (§32): SHA-pinned actions, no persisted credentials | zizmor, pedantic persona included: no findings (V4.3.2: 4 unpinned actions, 2 credential warnings) | ✅ |
| C4 | `CITATION.cff` is valid | cffconvert: valid against schema 1.2.0 | ✅ |
| C5 | `.editorconfig` resolves the same way in the Python and JavaScript cores | both resolve `trim_trailing_whitespace = false` for Markdown | ✅ |
| C6 | `tools/verify.py` runs on Python 3.9, 3.10, 3.11, 3.12 and 3.13 | V4.3.2's script raised `SyntaxError` on 3.10 and 3.11 | ✅ |
| C7 | `tools/verify.py` catches the blind spots measured in the V4.3.2 review | controlled mutations: a dangling subsection reference, an undefined erratum id, version drift in a module header, a zero-argument getter, a hook in a readonly class; all caught | ✅ |
| C8 | `tools/php_snippets.py` catches real compile and link errors | mutations: hook in a readonly class; implementation that no longer matches its interface; both caught | ✅ |
| C9 | *(V4.4.0)* `tools/verify.py` checks the errata range that the CHANGELOG introduction advertises | controlled mutation: V4.3.3's stale `E-001 … E-039` is caught | ✅ |
| C10 | *(V4.4.0)* The workflow, now with a timeout on every job (§32.1), is well-formed and passes the Actions audit | actionlint 1.7.12 and zizmor 1.33.1: no findings | ✅ |
| C12 | *(V4.4.0)* `manifest.json` is built from the text, and `tools/verify.py` fails when it is stale or when the Spec and the ARFA document disagree | controlled mutations: a §13 budget changed in the text; a P4 name changed in §3; both caught | ✅ |
| C13 | *(V4.4.0)* The `release` workflow is well-formed and passes the Actions audit | actionlint 1.7.12; zizmor 1.33.1, pedantic persona, after a comment on each write permission | ✅ |
| C11 | *(V4.4.0)* CI runs on GitHub: on the first push, all four jobs of `spec-ci` passed, PHP 8.4 and 8.5 included | run 48697575668 at `0d04c08` (2026-12-11) | ✅ |
| C14 | *(V4.5.0)* `manifest.json` carries the documentation rules of §17 and the tiers of §32.3, read from the text, and `tools/verify.py` fails when they drift | controlled mutations: the `// illustrative` marker changed in §17.3; a tier renamed in §32.3; both caught | ✅ |
| C15 | *(V4.6.0)* `manifest.json` carries the rules, the proof thresholds and the gate of §13.3 and §13.4 and the two checks of §29.1, read from the text, and `tools/verify.py` fails when they drift | controlled mutations: the flagged exponent of §13.3 lowered to 1.7; a rule renamed; the tolerance of §13.4 raised to 2%; its default modes changed; its benchmarks setting renamed; the §29.1 row of the instruction counts renamed. Each makes `tools/verify.py` reject the committed manifest; regenerated, the manifest carries the changed value, and the renamed row stops the extraction | ✅ |

## D. External sources

| # | Claim | Source | Verdict |
| --- | --- | --- | --- |
| D1 | Hooks on readonly properties are a language restriction since PHP 8.4, and the RFC to relax it was declined | PHPStan error identifier `property.hookReadOnly`; wiki.php.net RFC *Readonly hooks* (status: Declined) | 🔎 |
| D2 | `ReflectionProperty::setRawValue()` bypasses `set` hooks and throws on virtual properties | php.net manual | 🔎 |
| D3 | PHP-FIG's naming bylaw suffixes every interface and binds only FIG-released code | php-fig.org, *PSR Naming Conventions* | 🔎 |
| D4 | PER Coding Style 3.1 is the current version | php-fig.org/per/coding-style | 🔎 |
| D5 | NIST SP 800-63-4 is final (31 July 2025) and supersedes 800-63-3 | csrc.nist.gov | 🔎 |
| D6 | The OWASP Top 10:2025 list matches §21 | owasp.org/Top10/2025 | 🔎 |
| D7 | Pinning to a full commit SHA is the only immutable way to reference an action | GitHub Actions security-hardening guide | 🔎 |
| D8 | *(V4.4.0)* PHPStan 2 has levels 0 to 10, and `max` names the highest | phpstan.org, *Rule Levels*; PHPStan 2.0 release notes | 🔎 |
| D9 | *(V4.4.0)* PHP-CS-Fixer 3.95 ships `@PER-CS3x0` as its newest numbered PER set, marks `@PER-CS3.0` and `@PER-CS2.0` deprecated, and has no 3.1 set | cs.symfony.com, rule-set index (v3.95.33) | 🔎 |
| D10 | *(V4.4.0)* With libxml 2.9 or later, entity substitution stays off unless `LIBXML_NOENT`, `LIBXML_DTDVALID` or `LIBXML_DTDLOAD` asks for it; `libxml_disable_entity_loader()` is deprecated since PHP 8.0; `LIBXML_NO_XXE` needs PHP 8.4 and libxml 2.13 | php.net manual | 🔎 |
| D11 | *(V4.4.0)* SARIF 2.1.0 is an OASIS Standard (2020); CycloneDX 1.5 was released in 2023; ISO/IEC 29147:2018 and 30111:2019 are current | oasis-open.org; cyclonedx.org; iso.org | 🔎 |
| D12 | *(V4.4.0)* GitHub artifact attestations are SLSA provenance signed through Sigstore, and alone provide SLSA v1.0 Build Level 2 | docs.github.com, *Artifact attestations* | 🔎 |
| D13 | *(V4.4.0)* STRIDE was first described by Kohnfelder and Garg in *The Threats to Our Products* (Microsoft, 1999) | Kohnfelder's retrospective; Shostack, *20 Years of STRIDE* | 🔎 |
| D14 | *(V4.5.0)* Diátaxis names four kinds of documentation (tutorials, how-to guides, reference, explanation), each for a different need | Daniele Procida, diataxis.fr | 🔎 |
| D15 | *(V4.5.0)* rustdoc runs documentation examples as tests, and its `ignore` attribute marks an incomplete snippet, customarily with the reason | doc.rust-lang.org, *The rustdoc book*, "Documentation tests" | 🔎 |
| D16 | *(V4.5.0)* Symfony's backward-compatibility promise excludes code tagged `@internal`, and features tagged `@experimental` may break it from one minor version to the next, with the changelog explaining how to upgrade | symfony.com, *Our Backward Compatibility Promise* and *Experimental Features* | 🔎 |
| D17 | *(V4.5.0)* Psalm reports `InternalClass` and `InternalMethod` when `@internal` code is used from an unrelated namespace; `phpstan/phpstan-deprecation-rules` reports uses of `@deprecated` classes, methods, properties, constants and traits | psalm.dev, issue pages; github.com/phpstan/phpstan-deprecation-rules | 🔎 |
| D18 | *(V4.5.0)* llms.txt v2 asks for a Markdown version of each page at the same URL (`page.html.md`, `index.html.md`), linked with `rel="alternate" type="text/markdown"` | llmstxt.org (Jeremy Howard) | 🔎 |
| D19 | *(V4.6.0)* Cachegrind counts the instructions a program executes (`I refs`), and `--cache-sim=no` counts them without simulating the caches | valgrind.org, *Cachegrind: a high-precision tracing profiler* | 🔎 |
| D20 | *(V4.6.0)* PHP's cycle collector runs when its root buffer, 10,000 possible roots by default, fills | php.net manual, *Collecting Cycles* | 🔎 |

## E. Ecosystem grounding

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
| E1 | Hybrid error model: domain Result objects plus `Contract\Exception\*` (§8) | carried from V4.3 (E-032) | 🧩 |
| E2 | `kariricode/authorization` ships `AuthorizationResult` as `final readonly class` with `isGranted()`/`isDenied()` query methods | component source; basis of E-040's default VO form | 🧩 |
| E3 | `kariricode/validator`'s `ValidationResult` is a mutable accumulator with `merge()`, exposing `isValid()`/`getErrors()` methods | component source; basis of E-042 | 🧩 |
| E4 | `kariricode/contract ^4.1` names shared contracts with the `Interface` suffix (Configurator ADR-007) | ADR-007; basis of E-043 | 🧩 |
| E5 | The ORM hydrates with `newInstanceWithoutConstructor()` plus Reflection or bound closures | ORM source; E-041 migration applies | 🧩 |
| E6 | *(V4.4.0)* Cyclomatic is 1 plus the decisions, and a `match` counts once; nesting starts at the method body; the all-promoted constructor of a `readonly class` is exempt; public methods are reported only; the baseline only shrinks (§13.1, §13.2) | Devkit `resources/quality/complexity.php` | 🧩 |
| E7 | *(V4.4.0)* Devkit's eight PHP rules and twelve configuration rules carry the CWE ids §23 cites, and grade the forbidden constructs `medium` or `high`, `display_errors` `low` (§24.3) | Devkit `resources/security/semgrep-php.yaml`, `semgrep-config.yaml` | 🧩 |
| E8 | *(V4.4.0)* `security:scan` and `assure` end `passed`, `failed` or `incomplete` (exit 0, 1, 2); incomplete never passes; unknown severity blocks; confidence never waives; suppression markers and ignore files are refused | Devkit SPEC-010 (PE-02, PE-04, PE-06), `docs/security/SECURITY-SCAN.md`, `docs/CLI.md` | 🧩 |
| E9 | *(V4.4.0)* Findings are normalized with a SHA-256 fingerprint; evidence binds revision, source, run, configuration and policy, and verification recomputes the decision; a digest is a consistency check, not a signature | Devkit SPEC-009 (NF-01 to NF-07), SPEC-011 (EV-01 to EV-07), `docs/EVIDENCE.md` | 🧩 |
| E10 | *(V4.4.0)* The CI rules of §32.1 are Devkit's own | Devkit SPEC-012 (CI-01 to CI-04) | 🧩 |
| E11 | *(V4.4.0)* Release admission checks the checksum, the attestation for repository, revision, ref and workflow, the scan evidence, the SBOM and the licenses, and claims no SLSA level | Devkit `docs/security/SUPPLY-CHAIN.md` | 🧩 |
| E12 | *(V4.4.0)* The content of `SECURITY.md` (§24.5) and the handling targets of 7 and 14 days (§24.6) | `kariricode/framework` `SECURITY.md`; Devkit `SECURITY.md` and `docs/security/VULNERABILITY-RESPONSE.md` | 🧩 |
| E13 | *(V4.4.0)* The 20 component repositories: Devkit with root configs in 20; no QA tool in `require-dev` in any; PHPStan `level: max` in 20, its cognitive rule loaded in 18; Psalm `errorLevel="1"` in 19; a PER-CS 3.0 set in 14, `@PER-CS2.0` in 5, the moving `@PER-CS` alias in 1; `failOnRisky` and `failOnWarning` in 20, `failOnNotice` in 16, `failOnDeprecation` in 17; a complexity baseline in 19; a quality record in 20; `SECURITY.md` in 18; `devkit.lock` in 1; job timeouts in 1; installs with `--no-scripts --no-plugins` in none; checkouts without persisted credentials in 19 | survey of the repositories, 2026-12-10 | 🧩 |
| E14 | *(V4.5.0)* Of the 1,238 types declared in the `src/` of the 20 components, 1,218 have a docblock and 1,092 write C2–C5 as the five labelled paragraphs of §17.1, in 18 components; `kariricode/processor-pipeline` and `kariricode/property-inspector` use other forms | survey of the repositories, 2026-12-11 | 🧩 |
| E15 | *(V4.5.0)* The READMEs and `docs/` hold 248 PHP examples, of which 6 open with `<?php` and 6 assert a result; `kariricode/processor-pipeline` runs the 98 fenced `php` blocks of its docblocks after `tests/Documentation/prelude.php`, with assertions on, and only lints the ones that open with `// illustrative`, which it requires to parse (`tests/Documentation/DocblockExamplesTest.php`) | survey of the repositories, 2026-12-11 | 🧩 |
| E16 | *(V4.5.0)* `kariricode/parser` gives each of its 320 types one tier: 146 `@api`, 113 `@experimental`, 61 `@internal`, checked by `tests/Conformance/ApiSurfaceTest.php` (ADR-019); 7 other components tag 13 types `@internal`; no other component tags `@api` | survey of the repositories, 2026-12-11; parser ADR-019 | 🧩 |
| E17 | *(V4.5.0)* The 20 components keep 218 decision records, 27 specifications and 55 other documents (in 15), and no tutorial or how-to guide; 1 README (the parser's) has a section on its limits; no README uses a promotional adjective; 59 of the 394 code fences in the READMEs and `docs/` name no language | survey of the repositories, 2026-12-11 | 🧩 |
| E18 | *(V4.6.0)* Devkit 1.7.0 implements §13.3 and §13.4: `kcode perf:audit` (the three rules by access path, an audit baseline that only shrinks, SARIF and evidence) and `kcode perf:cachegrind` (steady pass, modes, a probe that refuses an instrumented run or one in the wrong mode, a tolerance of 1%, ratios to a reference); its CI runs the proofs of B9 to B11 | Devkit SPEC-015, ADR-027, `tests/performance-proof.php` | 🧩 |
| E19 | *(V4.6.0)* `kariricode/parser` gates its parse by the instructions of a steady pass (a warm-up and two passes less a warm-up and one), PCOV and Xdebug off, as ratios to nikic/php-parser measured in the same job, against a reviewed baseline with a tolerance of 1%; no other component counts instructions. Instructions do not measure time: the parser ran 8 to 10% fewer instructions than nikic/php-parser and took 7 to 19% more time, and its competition times the engines in interleaved rounds of one run | parser ADR-021, its SPEC-004, section 5.11, `tools/quality/performance-gate.py`, `.github/workflows/performance.yml`; search of the repositories, 2026-12-11 | 🧩 |
| E20 | *(V4.6.0)* The `src/` of the 51 KaririCode-PHP repositories that keep a `devkit.php`, Devkit excluded: 2,933 files, all parsed, and 9 findings in 4 repositories: `kariricode/query` 6 and `kariricode/orm` 1 (`KC-PERF-002`), `kariricode/async` 1 and `kariricode/eventloop` 1 (`KC-PERF-003`); no `KC-PERF-001` | Devkit 1.7.0's scanner at the default branches, 2026-12-11 | 🧩 |
| E21 | *(V4.6.0)* Four components state the time of their work in their README, each naming its measurement: `kariricode/class-discovery`, `kariricode/dependency-injection`, `kariricode/observability` and `kariricode/parser`; only the parser gates its instructions (E19). A time moves from run to run: by ±20% between the parser's rounds, and by up to a quarter between observability's runs, as its README states | the READMEs at the default branches, 2026-12-11; parser ADR-021 | 🧩 |
| E22 | *(V4.6.1)* Devkit 1.8.0 bundles the V4.6.0 manifest, and Devkit 1.7.0 the V4.5.0 one. Over the 49 KaririCode-PHP libraries, `spec:check` of Devkit 1.8.0 passes in 28, while a committed `devkit.lock`, a timeout on every job, installs without scripts and plugins, and `perf:audit` in CI are each found in 1; `perf:audit` finds the 9 findings of E20 | Devkit's CHANGELOG for 1.7.0 and 1.8.0; the survey of 2026-12-11 (tools, above) | 🧩 |
| E23 | *(V4.7.0)* Of the 157 exception classes in the `src/` of the 26 repositories, 27 classes in 16 repositories have 43 named constructors that take the message or a part of it (`$reason`, `$rule`, `$detail`, `$message`, …): `kariricode/async`, `async-primitives`, `cache`, `circuit-breaker`, `configurator`, `dependency-injection`, `devkit`, `dotenv`, `eventloop`, `logging`, `nosql`, `observability`, `queue`, `runtime`, `serializer` and `template` | survey of the repositories, 2026-12-17 (tools, above) | 🧩 |
| E24 | *(V4.7.0)* 26 methods outside an exception's hierarchy return an exception, in 6 repositories. 17 are adapters that map an error a driver raised or answered, which §8.4 allows: the converters of `kariricode/database` and the `Failures` of `kariricode/nosql`. 9 are helpers that E-074 removes, in `kariricode/nosql` (3), `circuit-breaker` (2), `serializer` (2), `devkit` (1) and `template` (1), such as `CsvReader::malformed()` | same survey | 🧩 |
| E25 | *(V4.7.0)* `Category::of()` and `Failure::of()` of `kariricode/exception` 2.1.11 on the exceptions of `kariricode/redis` before its ADR-027: a malformed frame and a reply over a limit read `PROTOCOL`, and a NaN argument and a refused command name `VALIDATION`, client faults whose text an edge shows; an invalid option reads `CONFIGURATION`, with the generic text. `CircuitBreakerConfig` of `kariricode/circuit-breaker`, at its defaults (`ignoreClientFaults` on), ignores the malformed frame and counts the invalid option. `kariricode/nosql`'s `UnexpectedReplyException`, raised for a reply of the wrong shape, is a `Protocol` | runs on PHP 8.4.28, 2026-12-17; the survey | 🧩 |
| E26 | *(V4.7.0)* The misuse exceptions of the ecosystem are `Configuration`: `ChannelMisuseException`, `PromiseMisuseException` and `WorkerMisuseException` of `kariricode/async`, `LoopMisuseException` of `kariricode/eventloop` (it and `PromiseMisuseException` call each case "a bug in the calling code"), `SerializerMisuseException` and `WorkerMisuseException` of `kariricode/queue` | the survey | 🧩 |
| E27 | *(V4.7.0)* `kariricode/exception` sets one final class per failure, built by named constructors whose text states the rule (its SPEC-001, section 4, and README), and reports the line that called a named constructor of the exception's hierarchy (section 2.1). The docblocks of `kariricode/contract` 2.16.1: `Runtime` is a store, a peer or a dependency that did not answer as expected; capacity the server lacks is `Runtime`, not `ResourceExhausted`; `Conflict` is a race lost to another writer; `Validation` is input the caller supplied | the source of both packages at their default branches, 2026-12-17 | 🧩 |
| E28 | *(V4.7.0)* The `src/` of 22 of the 26 repositories holds 156 inline `@var` tags before a statement (in 19 of them), 45 `@psalm-suppress` and 1 `@phpstan-ignore`; some `@var` tags give the type argument of a `new`, which PHP cannot write. PHPStan 2.3.7 tells a coding agent to add no `@phpstan-ignore` comment or baseline entry, to use no `assert()` or inline `@var` to override its inferred type, and to add no cast to silence an error | the survey; PHPStan 2.3.7, `src/Command/AnalyseCommand.php` | 🧩 / 🔎 |

## F. Still open

| # | Item | Why it is open | Verdict |
| --- | --- | --- | --- |
| F1 | CI had not yet run on GitHub | closed: the first push ran `spec-ci` green (C11) | ✅ |
| F2 | The `v4.3.3`, `v4.4.0` and `v4.5.0` tags must be signed | `v4.4.0` and `v4.5.0` are signed tags, which GitHub verified before the `release` workflow published them (2026-12-11, E-069); V4.3.3 (`3533941`) and V4.3.2 (`3501d73`) have no tag; only the author's key can sign one | ⚠️ |
| F3 | Naming convention for `kariricode/contract` | author decision (E-043) | ⚠️ |
| F4 | Copyright holder: personal name or the brand owner | author decision | ⚠️ |
| F5 | PHPStan at level max over the examples | the examples reference domain types they do not define, by design; compile and load is the gate | ⚖️ |
| F6 | Devkit's generated defaults are below §29.1, and Devkit has no command that checks a coverage floor | still so in Devkit 1.7.0: PHPStan 9, Psalm 3, `@PSR12`, PHPUnit not failing on risky tests or warnings; no component is affected, since all 20 commit root configs (E-049), as Devkit itself does since 1.7.0 (its ADR-026); a Devkit follow-up | ⚠️ |
| F7 | §4 and ARFA 1.3 defined conformance levels differently | closed by E-060: §4 follows ARFA 1.3, whose text is now in `arfa/` | ✅ |
| F10 | Whether ARFA itself adds profiling to P5, or the budgeted adaptive loop to P3 | an ARFA change, decided by its author; KaririCode requires both meanwhile (E-061) | ⚠️ |
| F8 | V4.6.0 is a release candidate | closed: `v4.6.0` is a signed tag, which GitHub verifies (2026-12-12, E-070) | ✅ |
| F9 | The components adopt the new controls (§33) | from E13: `devkit.lock` in 19, job timeouts in 19, installs without scripts and plugins in 20, failing on notices and deprecations in 4, a PER-CS 3.0 set in 6, the cognitive-complexity rule in 2, `SECURITY.md` in 2, Psalm level 1 without PHPStan or Psalm baselines in 1, checkout credentials in 1, ARFA and ASVS declarations in 1 (`kariricode/exception`) | ⚠️ |
| F11 | `kcode docs:examples:run`, the check of §17.3, is not yet in a Devkit release | closed: Devkit 1.6.0 released it on 2026-12-11 (E-069) | ✅ |
| F12 | The components adopt the documentation standard and the tiers (§33) | from E14 to E17: examples that run in 1 component, tiers on every type in 1, a *Limits* section in 1, a *Compatibility* section in none, fences with a language in 335 of 394 | ⚠️ |
| F13 | The components adopt §13.3 and §13.4 (§33) | from E19 to E21: 9 findings in 4 components to fix or list in a baseline; of the 4 components that state times, only the parser gates its instructions, through its own scripts | ⚠️ |
| F14 | Devkit reads the rules of §13.3 and §13.4 from `manifest.json` | Devkit 1.7.0 bundles the V4.5.0 manifest and keeps the three rules and the gate's defaults in its own code; checking them against `rules.performance` is a Devkit follow-up, as F6 is | ⚠️ |
| F15 | V4.7.0 is a release candidate | the author's review and the signed `v4.7.0` tag come before it is final; V4.6.1 and V4.6.2 were not tagged | ⚠️ |
| F16 | The components adopt §8.4 and E-077 (§33) | from E23 to E28: 43 named constructors that take a text in 16 repositories, 9 helpers that build an exception in 5, `kariricode/nosql`'s `UnexpectedReplyException` in a client-fault family, and the inline overrides of 22 repositories to fix or explain; the examples of `kariricode/exception`'s README, whose classes declare no private constructor | ⚠️ |
| F17 | A family of its own for a misuse of a component's API | an author decision: `Configuration` gives the right answer at the edges (500, a generic message, dead letters at once), but a circuit breaker counts it as a failure of the dependency (E25, E26); a family would change `kariricode/contract`, `kariricode/exception` and every protocol package | ⚠️ |
| F18 | Devkit checks §8.4 and E-077 | Devkit 1.8.0 bundles the V4.6.0 manifest and checks neither the shape nor the family of an exception, nor inline overrides; the conformance tests of `kariricode/redis` (its ADR-027) are a model; a Devkit follow-up, as F6 and F14 are | ⚠️ |

## Final verdict (V4.7.0)

V4.7.0 gives an exception the same treatment the earlier versions gave examples, documentation and performance: what the ecosystem already does, written down and checked. The shape it states is the one `kariricode/exception` sets (E27): one final class per failure, built only by named constructors whose text states the rule, its data typed, built where it is thrown, because PHP records the line of creation (B13). The family is the answer every edge gives, so it follows who can fix the failure, and a dependency's answer is never the caller's fault: measured, the other reading made a malformed reply from a server a client fault, which ADR-001 answers with a 400 and its message, and hid it from a circuit breaker (E25). A misuse takes `Configuration`, as six ecosystem classes already do (E26), and an inline override of an analyser is a suppression, as PHPStan itself tells agents (E28). Six examples changed and all 14 compile and load (A5). Still open: the author's review and the signed tag (F15), the components' adoption, listed (F16), a family of its own for misuse (F17) and the Devkit checks (F18).

## Previous verdict (V4.6.2)

The executable attribute checks cover the three revised examples. The
candidate still requires author review and a signed tag (F15).

### Final verdict (V4.6.1, carried forward)

V4.6.1 changes no rule. It names Devkit 1.8.0, the release that holds a component to V4.6.0, as the reference toolchain, and records the signed `v4.6.0` tag (E-070). The survey behind E22 shows why the toolchain alone is not enough: `spec:check` passes in 28 of the 49 libraries, while the controls of §32.1 and §19.6 that it does not read are missing in 48. Still open: the author's review and the signed `v4.6.1` tag (F15).

### Final verdict (V4.6.0, carried forward)

V4.5.0 held documentation to the rule that its examples run; V4.6.0 holds performance to the rule that a measurement proves it. A rule for algorithmic cost exists only with a proof: in every mode, each doubling of the data multiplies the instructions of the form it flags by at least 2^1.8 and those of its remedy by at most 2^1.2, and three forms pass (B9 to B11). A performance number comes from a run that proves it was not instrumented (B12); its instructions are kept by a gate against a reviewed baseline, and a claim of speed rests on times compared within one run, never on instruction counts: the method `kariricode/parser` already uses (E19). Devkit 1.7.0, the new reference toolchain, implements both (E18). No PHP example changed. Still open: the author's review and the signed tag (F8), the components' adoption, listed (F13), and Devkit reading these rules from the manifest (F14).

### Final verdict (V4.5.0, carried forward)

V4.3.3 made the examples meet a compiler and V4.4.0 made the gate trustworthy; V4.5.0 holds documentation to the same rule. A docblock has a form a tool can read, the form 18 of the 20 components already write (E14); an example runs, as one component already proves (E15); a number names its measurement; a README states its limits and what its version number promises, in tiers the parser already applies to every type (E16). No code rule changed and no PHP example changed. Still open: the author's review and the signed tags, the release of `kcode docs:examples:run` (F11), and the components' adoption, listed (F12), not hidden.

### Final verdict (V4.4.0, carried forward)

V4.3.3 made the examples meet a compiler; V4.4.0 makes the gate itself trustworthy. The criteria of §29.1 are exact and match what the components already run; the security gate cannot pass on a check that did not run; the controls name the constructs a tool detects; CI, releases, the security document and the handling of reports have rules. Each new rule is grounded in KaririCode Devkit 1.5.0, which implements it, or in what most of the twenty components already do; where components lag, the gap is listed (F9), not hidden. Still open: the author's review of this release candidate and the signed tags, two earlier author decisions and the Devkit defaults (F6). The level vocabulary is now ARFA 1.3's own (F7, closed).

---

*KaririCode Specification **V4.7.0** — ARFA 1.3. Module: Proof Checklist. Part of the KaririCode Specification V4.7.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
