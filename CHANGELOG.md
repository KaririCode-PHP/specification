# Changelog

All notable changes to the KaririCode Specification are recorded here at a high
level. The **full, normative errata** (with method and resolution for every
correction, `E-001 … E-039`) live in [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md).

This project adheres to [Semantic Versioning](https://semver.org). ARFA (the
architecture) versions independently of the Spec; it is currently **1.3**.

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

[4.3.2]: spec/07-Changelog-and-Errata.md
