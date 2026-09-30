# KaririCode Framework — Code Quality Specification

## **V4.3.3** · ARFA 1.3 — Adaptive Reactive Flow Architecture · *Master Index*

This is the **index** for the KaririCode Specification. The standard is split into focused modules; **every module carries the same version — V4.3.3 (ARFA 1.3)** — so you only need to remember one number. Section numbers (`§N`) are **global** across all modules; this index maps each one to its file.

| Field | Value |
| --- | --- |
| **Version (all modules)** | **4.3.3 (ARFA 1.3)** |
| **Status** | Final Release |
| **Date** | September 2026 |
| **Author** | Walmir Silva |
| **Supersedes** | V4.3.2, V4.3.1, V4.3, V4.2, V4.1, V4.0, V3.2 (ARFA 1.2) and all prior |
| **Security baseline** | OWASP ASVS 5.0 (May 2025) · OWASP Top 10:2025 · NIST SP 800-63-4 |
| **Formatting floor** | PER Coding Style 3.1 (successor to PSR-12) |
| **License** | MIT |

> **ARFA is 1.3 and stays 1.3.** ARFA versions the *architecture* (the five principles P1–P5 + the L1/L2 conformance levels). The Specification version (4.3.x) versions *how* ARFA is applied. None of the V4.x work added, removed, or redefined a principle, so ARFA does not bump. See `01-Foundations.md` §3.1 for the ARFA changelog.

---

## How the modules fit together

| Module | Covers | Sections / IDs |
| --- | --- | --- |
| **`00-README.md`** *(this file)* | Index, version, how to cite, the § → file map | — |
| **`01-Foundations.md`** | Philosophy, Literature Map, the five ARFA principles, conformance levels (L1/L2) | **§1–§4** |
| **`02-Type-System-and-Domain-Modeling.md`** | Type taxonomy (DPO/VO/Entity), make-illegal-states-unrepresentable, aggregates, **error model**, serialization & **reconstitution**, enums, property hooks, concurrency & state safety | **§5–§12** |
| **`03-Code-Standardization.md`** | Complexity budgets, method design (Martin × Ousterhout), connascence, naming, documentation, antipatterns, testing standard | **§13–§19** |
| **`04-Security.md`** | Security philosophy, OWASP Top 10:2025 map, OWASP ASVS 5.0 map, concrete controls, security gate | **§20–§24** |
| **`05-Aesthetics.md`** | Code aesthetics, output (CLI/error) aesthetics, UI design tokens (WCAG 2.2 AA) | **§25–§27** |
| **`06-Process-and-Governance.md`** | The 18 principles, quality gate, PHP 8.4+ features, ecosystem integration, versioning, migration | **§28–§33** |
| **`07-Changelog-and-Errata.md`** | Every correction with method + resolution | **E-001 … E-047** |
| **`08-Proof-Checklist.md`** | Verification of this version (what is proven vs. asserted) | — |

---

## Quick § → module lookup

- **§1–§4** → `01-Foundations.md`
- **§5–§12** → `02-Type-System-and-Domain-Modeling.md`
- **§13–§19** → `03-Code-Standardization.md`
- **§20–§24** → `04-Security.md`
- **§25–§27** → `05-Aesthetics.md`
- **§28–§33** → `06-Process-and-Governance.md`
- **E-001…E-047** → `07-Changelog-and-Errata.md`

## How to cite

Cite by version + global section, e.g. **"KaririCode Spec V4.3.3 §8.2"** (error model) or **"V4.3.3 §9.2"** (reconstitution). Errata as **"E-035"**. Because section numbers are global, a citation is unambiguous regardless of which module file it physically lives in.

## The one-paragraph summary

KaririCode code follows **ARFA 1.3** (P1 immutable state · P2 reactive flow · P3 adaptive context · P4 protocol agnosticism · P5 continuous observability), at conformance **L1** (structural) or **L2** (reactive). Domain types are **DPO / Value Object / Entity**; illegal states are made unrepresentable. The **error model is a hybrid**: domain *Result objects* for expected outcomes, the `Contract\Exception\*` hierarchy for breaches/`NotFound`/infra (fail-fast, paired with `canX()`), security paths **fail closed**; the generic `Result<T,E>` monad is optional. Reconstitution uses the ORM **Data Mapper / Hydrator** (`newInstanceWithoutConstructor`, no re-validation). Coupling is governed by **connascence**; complexity by **budgets**; security by **OWASP ASVS 5.0 + Top 10:2025**; formatting by **PER Coding Style**; UI by **design tokens + WCAG 2.2 AA**. Quality is **verified, not asserted** (automated gate + conformance tests).

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Master index.*
*© 2025–2026 Walmir Silva. Licensed under MIT.*
