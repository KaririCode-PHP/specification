# Changelog

All notable changes to the KaririCode Specification are recorded here at a high
level. The **full, normative errata** (with method and resolution for every
correction, `E-001 … E-039`) live in [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md).

This project adheres to [Semantic Versioning](https://semver.org). ARFA (the
architecture) versions independently of the Spec; it is currently **1.3**.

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

[4.3.3]: spec/07-Changelog-and-Errata.md
[4.3.2]: spec/07-Changelog-and-Errata.md
[4.3.1]: spec/07-Changelog-and-Errata.md
[4.3.0]: spec/07-Changelog-and-Errata.md
[4.2.0]: spec/07-Changelog-and-Errata.md
[4.1.0]: spec/07-Changelog-and-Errata.md
[4.0.0]: spec/07-Changelog-and-Errata.md
