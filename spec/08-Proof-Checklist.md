# KaririCode Specification V4.5.0 — Proof Checklist

> **KaririCode Specification V4.5.0 · ARFA 1.3** — Module 08: how this version was verified, with which tool, and what remains open. An all-green badge would itself be suspect (§29, E-006), so the residual is stated plainly.

---

**Legend:** ✅ PROVEN (tool run, recorded here) · 🔎 VERIFIED-EXT (authoritative source) · 🧩 GROUNDED (KaririCode's real code) · ⚖️ JUDGMENT (literature-backed stance) · ⚠️ OPEN (honest residual).

## Tools used for this version

**V4.5.0.** `tools/verify.py` and `tools/manifest.py` (Python 3.13), with controlled mutations for the new manifest rules; markdownlint-cli2 0.23.2. The survey behind section E's *(V4.5.0)* rows counted declarations, docblock labels and tiers with PHP 8.3.6's tokenizer (`PhpToken::tokenize`), and Markdown fences, headings and documents with a Python script, over the twenty component repositories at their default branches on 2026-12-11. No PHP example changed (A0).

**V4.4.0.** `tools/verify.py` (Python 3), with controlled mutations for its new check; markdownlint-cli2 0.23.2; actionlint 1.7.12 and zizmor 1.33.1 (offline audits, pedantic persona) on the changed workflow; cffconvert 2.0.0 on `CITATION.cff`. No PHP example changed (A0), so the compile runs of V4.3.3 stand, and GitHub's runners repeated them on PHP 8.4 and 8.5 at the first push (C11). The rows marked *(V4.4.0)* in section E were checked against KaririCode Devkit 1.5.0 (commit `a1ed513`) and the twenty component repositories as cloned on 2026-12-10.

**V4.3.3, carried forward.** PHP **8.4.23** and **8.5.8** (`php -l` plus execution, through `tools/php_snippets.py`); PHP-CS-Fixer 3.95.27 (`@PER-CS`); markdownlint-cli2 0.23.2, the version bundled by the pinned CI action; actionlint 1.7.12; zizmor 1.30.1; cffconvert 2.0.0; the EditorConfig cores for Python and JavaScript (3.0.2); Python 3.9 to 3.13 (through uv) for `tools/verify.py`.

Sections A to E record what V4.3.3 verified; they carry forward because neither V4.4.0 nor V4.5.0 changed a PHP example or a rule that sections B and E test. Rows marked *(V4.4.0)* or *(V4.5.0)* were added by that version.

## A. PHP examples: compiled, not just read

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
| A0 | *(V4.4.0, V4.5.0)* The 14 PHP examples are byte-identical to V4.3.3 | the `php` blocks of the three versions, compared | ✅ |
| A1 | All 14 PHP examples compile, link and load without a warning on PHP 8.4.23 and 8.5.8 | `tools/php_snippets.py`, also run by CI | ✅ |
| A2 | Two V4.3.2 examples (§5.2, §8.2) did not compile: *"Hooked properties cannot be readonly"* | `php -l` on both versions; fixed by E-040 | ✅ |
| A3 | The §8.2 implementation links against the interface the spec itself defines | autoloading between examples in `tools/php_snippets.py` | ✅ |
| A4 | The spec's PHP follows PER Coding Style | PHP-CS-Fixer `@PER-CS`: `fn (` and the missing blank line after `namespace` were real and are fixed (E-046). Its one remaining suggestion, removing the blank line between attributed parameters, is allowed by PER-CS 3.1 (section 12.2); the tool implements 3.0 | ✅ / ⚖️ |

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

## F. Still open

| # | Item | Why it is open | Verdict |
| --- | --- | --- | --- |
| F1 | CI had not yet run on GitHub | closed: the first push ran `spec-ci` green (C11) | ✅ |
| F2 | The `v4.3.3`, `v4.4.0` and `v4.5.0` tags must be signed | only the author's key can sign (`git tag -s`); `v4.3.2` was not signed | ⚠️ |
| F3 | Naming convention for `kariricode/contract` | author decision (E-043) | ⚠️ |
| F4 | Copyright holder: personal name or the brand owner | author decision | ⚠️ |
| F5 | PHPStan at level max over the examples | the examples reference domain types they do not define, by design; compile and load is the gate | ⚖️ |
| F6 | Devkit's generated defaults are below §29.1, and Devkit has no command that checks a coverage floor | PHPStan 9, Psalm 3, `@PSR12`, PHPUnit not failing on risky tests or warnings; no component is affected, since all 20 commit root configs (E-049); a Devkit follow-up | ⚠️ |
| F7 | §4 and ARFA 1.3 defined conformance levels differently | closed by E-060: §4 follows ARFA 1.3, whose text is now in `arfa/` | ✅ |
| F10 | Whether ARFA itself adds profiling to P5, or the budgeted adaptive loop to P3 | an ARFA change, decided by its author; KaririCode requires both meanwhile (E-061) | ⚠️ |
| F8 | V4.5.0 is a release candidate | the author's review comes before the signed tag; V4.4.0 can still be tagged at its own commit | ⚠️ |
| F9 | The components adopt the new controls (§33) | from E13: `devkit.lock` in 19, job timeouts in 19, installs without scripts and plugins in 20, failing on notices and deprecations in 4, a PER-CS 3.0 set in 6, the cognitive-complexity rule in 2, `SECURITY.md` in 2, Psalm level 1 without PHPStan or Psalm baselines in 1, checkout credentials in 1, ARFA and ASVS declarations in 1 (`kariricode/exception`) | ⚠️ |
| F11 | `kcode docs:examples:run`, the check of §17.3, is not yet in a Devkit release | until it is, components run their examples as `kariricode/processor-pipeline` does, through a test (E15) | ⚠️ |
| F12 | The components adopt the documentation standard and the tiers (§33) | from E14 to E17: examples that run in 1 component, tiers on every type in 1, a *Limits* section in 1, a *Compatibility* section in none, fences with a language in 335 of 394 | ⚠️ |

## Final verdict (V4.5.0)

V4.3.3 made the examples meet a compiler and V4.4.0 made the gate trustworthy; V4.5.0 holds documentation to the same rule. A docblock has a form a tool can read, the form 18 of the 20 components already write (E14); an example runs, as one component already proves (E15); a number names its measurement; a README states its limits and what its version number promises, in tiers the parser already applies to every type (E16). No code rule changed and no PHP example changed. Still open: the author's review and the signed tags, the release of `kcode docs:examples:run` (F11), and the components' adoption, listed (F12), not hidden.

### Final verdict (V4.4.0, carried forward)

V4.3.3 made the examples meet a compiler; V4.4.0 makes the gate itself trustworthy. The criteria of §29.1 are exact and match what the components already run; the security gate cannot pass on a check that did not run; the controls name the constructs a tool detects; CI, releases, the security document and the handling of reports have rules. Each new rule is grounded in KaririCode Devkit 1.5.0, which implements it, or in what most of the twenty components already do; where components lag, the gap is listed (F9), not hidden. Still open: the author's review of this release candidate and the signed tags, two earlier author decisions and the Devkit defaults (F6). The level vocabulary is now ARFA 1.3's own (F7, closed).

---

*KaririCode Specification **V4.5.0** — ARFA 1.3. Module: Proof Checklist. Part of the KaririCode Specification V4.5.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
