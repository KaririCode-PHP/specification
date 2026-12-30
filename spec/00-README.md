# KaririCode Framework — Code Quality Specification

## **V4.12.0** · ARFA 1.3 — Adaptive Reactive Flow Architecture · *Master Index*

This is the **index** for the KaririCode Specification. The standard is split into focused modules; **every module carries the same version — V4.12.0 (ARFA 1.3)** — so you only need to remember one number. Section numbers (`§N`) are **global** across all modules; this index maps each one to its file.

| Field | Value |
| --- | --- |
| **Version (all modules)** | **4.12.0 (ARFA 1.3)** |
| **Status** | Release candidate: final once the author has reviewed it and signed the `v4.12.0` tag (proof checklist F24) |
| **Date** | December 2026 |
| **Author** | Walmir Silva |
| **Supersedes** | V4.11.1, V4.11.0, V4.10.3, V4.10.2, V4.10.1, V4.10.0, V4.9.0, V4.8.1, V4.8.0, V4.7.0, V4.6.2, V4.6.1, V4.6.0, V4.5.0, V4.4.0, V4.3.3, V4.3.2, V4.3.1, V4.3, V4.2, V4.1, V4.0, V3.2 (ARFA 1.2) and all prior |
| **Security baseline** | OWASP ASVS 5.0 (May 2025) · OWASP Top 10:2025 · NIST SP 800-63-4 · MITRE CWE |
| **Supply chain & evidence** | CycloneDX 1.5 SBOM · SARIF 2.1.0 · build-provenance attestations (SLSA format) · ISO/IEC 30111 and 29147 for vulnerability handling |
| **Reference toolchain** | KaririCode Devkit (`kcode`) 1.9.0 |
| **Formatting floor** | PER Coding Style 3.1 (successor to PSR-12) |
| **License** | MIT |

> **ARFA is 1.3 and stays 1.3.** ARFA versions the *architecture* (the five principles P1–P5 and the three conformance levels). The Specification version (4.x) versions *how* ARFA is applied. None of the V4.x work added, removed, or redefined a principle, so ARFA does not bump. See `01-Foundations.md` §3.1 for the ARFA changelog. Since V4.4.0, §4 uses ARFA 1.3's own three levels (E-060).

---

## How the modules fit together

| Module | Covers | Sections / IDs |
| --- | --- | --- |
| **`00-README.md`** *(this file)* | Index, version, how to cite, the § → file map | — |
| **`01-Foundations.md`** | Philosophy, Literature Map, the five ARFA principles, conformance levels (Core, Reactive, Full) | **§1–§4** |
| **`02-Type-System-and-Domain-Modeling.md`** | Type taxonomy (DPO/VO/Entity), make-illegal-states-unrepresentable, aggregates, **error model**, serialization & **reconstitution**, enums, property hooks, concurrency & state safety | **§5–§12** |
| **`03-Code-Standardization.md`** | Complexity budgets, algorithmic cost, measured performance and measured hot paths, method design (Martin × Ousterhout), connascence, naming (how to choose a name), the documentation standard (docblocks, the four kinds of document, capability overview, examples that run, evidence and limits, portal admission), antipatterns, testing standard | **§13–§19** |
| **`04-Security.md`** | Security philosophy, OWASP Top 10:2025 map, OWASP ASVS 5.0 map, concrete controls, fail-closed security gate, `SECURITY.md`, vulnerability handling, who runs and who decides the gate | **§20–§24** |
| **`05-Aesthetics.md`** | Code aesthetics, output (CLI/error) aesthetics, UI design tokens (WCAG 2.2 AA) | **§25–§27** |
| **`06-Process-and-Governance.md`** | The 18 principles, quality gate and quality record, PHP 8.4+ features, ecosystem integration, versioning, CI hardening, release integrity, the compatibility promise, migration | **§28–§33** |
| **`07-Changelog-and-Errata.md`** | Every correction with method + resolution | **E-001 … E-103** |
| **`08-Proof-Checklist.md`** | Verification of this version (what is proven vs. asserted) | — |

---

## Quick § → module lookup

- **§1–§4** → `01-Foundations.md`
- **§5–§12** → `02-Type-System-and-Domain-Modeling.md`
- **§13–§19** → `03-Code-Standardization.md`
- **§20–§24** → `04-Security.md`
- **§25–§27** → `05-Aesthetics.md`
- **§28–§33** → `06-Process-and-Governance.md`
- **E-001…E-103** → `07-Changelog-and-Errata.md`

## How to cite

Cite by version + global section, e.g. **"KaririCode Spec V4.12.0 §8.2"** (error model) or **"V4.12.0 §9.2"** (reconstitution). Errata as **"E-035"**. Because section numbers are global, a citation is unambiguous regardless of which module file it physically lives in.

## The one-paragraph summary

KaririCode code follows **ARFA 1.3** (P1 immutable state · P2 reactive flow · P3 metric-driven adaptive control · P4 protocol independence · P5 continuous observability), at conformance level **1 Core**, **2 Reactive** or **3 Full**. Domain types are **DPO / Value Object / Entity**; illegal states are made unrepresentable. The **error model is a hybrid**: domain *Result objects* for expected outcomes, the `Contract\Exception\*` hierarchy for breaches/`NotFound`/infra (fail-fast, paired with `canX()`), each failure one final class built by named constructors, in the family of whoever can fix it, security paths **fail closed**; the generic `Result<T,E>` monad is optional. Reconstitution uses the ORM **Data Mapper / Hydrator** (`newInstanceWithoutConstructor`, no re-validation). Coupling is governed by **connascence**; complexity by **budgets**, which a loop a benchmark measures may trade for speed; names by **concept and grammar**; algorithmic cost by **rules a measurement proves**, performance by **instruction counts against a reviewed baseline**, and speed by **times compared within one run**; documentation by **content**: its README shows the capabilities and practical uses, its examples run, its numbers name their measurement, it states its limits, and each public type says what its version promises (`@api`, `@experimental`, `@internal`); security by **OWASP ASVS 5.0 + Top 10:2025**; formatting by **PER Coding Style**; UI by **design tokens + WCAG 2.2 AA**. Quality is **verified, not asserted**: the gate runs through **KaririCode Devkit** with a pinned toolchain; the security gate **fails closed**, so a check that did not complete never passes; CI and releases are hardened (SHA-pinned actions, read-only tokens, checksums, verified provenance, a CycloneDX SBOM).

---

*KaririCode Specification **V4.12.0** — ARFA 1.3. Master index.*
*© 2025–2026 Walmir Silva. Licensed under MIT.*
