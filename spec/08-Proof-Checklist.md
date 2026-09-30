# KaririCode Specification V4.3.3 — Proof Checklist

> **KaririCode Specification V4.3.3 · ARFA 1.3** — Module 08: how this version was verified, with which tool, and what remains open. An all-green badge would itself be suspect (§29, E-006), so the residual is stated plainly.

---

**Legend:** ✅ PROVEN (tool run, recorded here) · 🔎 VERIFIED-EXT (authoritative source) · 🧩 GROUNDED (KaririCode's real code) · ⚖️ JUDGMENT (literature-backed stance) · ⚠️ OPEN (honest residual).

## Tools used for this version

PHP **8.4.23** and **8.5.8** (`php -l` plus execution, through `tools/php_snippets.py`); PHP-CS-Fixer 3.95.27 (`@PER-CS`); markdownlint-cli2 0.23.2, the version bundled by the pinned CI action; actionlint 1.7.12; zizmor 1.30.1; cffconvert 2.0.0; the EditorConfig cores for Python and JavaScript (3.0.2); Python 3.9 to 3.13 (through uv) for `tools/verify.py`.

## A. PHP examples: compiled, not just read

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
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

## E. Ecosystem grounding

| # | Claim | Evidence | Verdict |
| --- | --- | --- | --- |
| E1 | Hybrid error model: domain Result objects plus `Contract\Exception\*` (§8) | carried from V4.3 (E-032) | 🧩 |
| E2 | `kariricode/authorization` ships `AuthorizationResult` as `final readonly class` with `isGranted()`/`isDenied()` query methods | component source; basis of E-040's default VO form | 🧩 |
| E3 | `kariricode/validator`'s `ValidationResult` is a mutable accumulator with `merge()`, exposing `isValid()`/`getErrors()` methods | component source; basis of E-042 | 🧩 |
| E4 | `kariricode/contract ^4.1` names shared contracts with the `Interface` suffix (Configurator ADR-007) | ADR-007; basis of E-043 | 🧩 |
| E5 | The ORM hydrates with `newInstanceWithoutConstructor()` plus Reflection or bound closures | ORM source; E-041 migration applies | 🧩 |

## F. Still open

| # | Item | Why it is open | Verdict |
| --- | --- | --- | --- |
| F1 | CI has not yet run on GitHub | its three jobs were reproduced locally with the same tool versions; closes on the first push | ⚠️ |
| F2 | The `v4.3.3` tag must be signed | only the author's key can sign (`git tag -s`) | ⚠️ |
| F3 | Naming convention for `kariricode/contract` | author decision (E-043) | ⚠️ |
| F4 | Copyright holder: personal name or the brand owner | author decision | ⚠️ |
| F5 | PHPStan at level max over the examples | the examples reference domain types they do not define, by design; compile and load is the gate | ⚖️ |

## Final verdict (V4.3.3)

The claim that closed V4.3.2, "structurally sound", was true but insufficient: the examples had never met a compiler. V4.3.3 closes that gap. Every PHP example now compiles, links and loads on PHP 8.4 and 8.5, in CI as well as here; the rules behind the examples were tested at runtime; and the repository passes the linters and the Actions security audit it previously failed. What remains open is listed in section F: one environmental item (the first CI run on GitHub), one action only the author can take (signing the tag), and two decisions that belong to the author.

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Module: Proof Checklist. Part of the KaririCode Specification V4.3.3; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
