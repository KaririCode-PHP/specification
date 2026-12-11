# KaririCode Specification V4.4.0 — Part I — Foundations

> **KaririCode Specification V4.4.0 · ARFA 1.3** — §1–§4: Philosophy, Literature Map, ARFA Principles, Conformance Levels. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 1. Philosophy

**Axiom (unchanged).** *Type-Safety > Performance Raw.* Prefer failures the compiler or a static analyzer can catch over failures that reach production.

Three governing maxims, in priority order:

1. **Make illegal states unrepresentable** (Minsky, in the ML/OCaml tradition; popularized for DDD by Wlaschin). The strongest validation is a type that *cannot* hold an invalid value: an `EmailAddress` that exists is valid by construction. This subsumes most defensive checking.
2. **Prefer deep modules** (Ousterhout, *APoSD*). A module's worth is its functionality over its interface complexity. Favor simple interfaces over many tiny classes; decomposition is a means to clarity, never an end. This tempers — without contradicting — Martin's "small functions."
3. **Reduce complexity, where complexity = dependencies + obscurity** (Ousterhout). Every rule below lowers one of these two.

### 1.1 Trade-offs Accepted

| Trade-off | Cost | Benefit | Literature |
| --- | --- | --- | --- |
| Immutability by default | small, workload-dependent (PHP copy-on-write softens it) | No data races, full auditability | Fowler, *Value Object* |
| Verbosity at boundaries | More code | Clarity, IDE support, illegal states excluded | Minsky; Wlaschin |
| Domain Result objects over exceptions (for expected outcomes) | Ceremony on the happy path | A normal failure branch can't be silently dropped (A10:2025) | Wlaschin; Meyer |
| Pure enums (default) | Manual DDL/serialization mapping | Identity by name; no magic values | Fowler |
| Zero Composer deps (runtime) | Reimplementation effort | Minimal supply-chain surface (A03:2025) | OWASP Top 10:2025 |

## 2. Literature Map

Every normative concept traces to a primary source; treat the right column as canonical.

| KaririCode concept | Canonical source |
| --- | --- |
| Value Object, Entity, Aggregate, Repository, Domain Event, Ubiquitous Language | Eric Evans, *Domain-Driven Design* (2003); Vaughn Vernon, *Implementing DDD* (2013) |
| "DPO" = Command / Input Model / Parameter Object (validated, immutable input); Anemic Domain Model caution; CQRS | Fowler, *PoEAA* (2002) + bliki; Greg Young (CQRS) |
| SOLID, the Dependency Rule, Clean Architecture | Robert C. Martin, *Clean Code* (2008), *Clean Architecture* (2017) |
| Favor composition over inheritance; program to an interface | Gamma/Helm/Johnson/Vlissides, *Design Patterns* (1994) |
| Deep modules, design-it-twice, complexity model, value of comments | John Ousterhout, *A Philosophy of Software Design* (2018) |
| Connascence taxonomy | Meilir Page-Jones (1992 article; *What Every Programmer Should Know About OO Design*, 1995) |
| Make illegal states unrepresentable; `Result` / railway-oriented programming | Yaron Minsky (ML/OCaml, c. 2010); Scott Wlaschin, *Domain Modeling Made Functional* (2018) |
| Command–Query Separation | Bertrand Meyer, *Object-Oriented Software Construction* (1997) |
| Collecting Parameter (a mutable accumulator for one pass, §8.2) | Kent Beck, *Smalltalk Best Practice Patterns* (1997) |
| Information hiding / module decomposition criteria | David Parnas (1972) |
| Cyclomatic complexity | Thomas McCabe (1976) |
| Cognitive complexity | G. Ann Campbell / SonarSource (2018) |
| Hexagonal Architecture (Ports & Adapters) → Protocol Agnosticism | Alistair Cockburn (2005) |
| Autonomic feedback loop (MAPE-K) → Adaptive Context | IBM, *Architectural Blueprint for Autonomic Computing* (2003) |
| Observability signals | OpenTelemetry; modern SRE practice |
| Coding style, autoloading, interop | PER Coding Style 3.1 (successor to PSR-12); PSR-1, PSR-4, PSR-3/6/7/11/14/16 |
| Security verification & risk | OWASP ASVS 5.0; OWASP Top 10:2025; NIST SP 800-63-4 (2025) |
| Threat modeling by trust boundary (STRIDE) | Loren Kohnfelder & Praerit Garg, *The Threats to Our Products* (Microsoft, 1999); Adam Shostack, *Threat Modeling: Designing for Security* (2014) |
| Weakness and vulnerability identifiers | MITRE CWE; CVE; FIRST CVSS |
| Static-analysis results interchange | OASIS SARIF 2.1.0 (2020) |
| Software bill of materials | OWASP CycloneDX 1.5 (2023) |
| Build provenance | SLSA v1.0 (OpenSSF, 2023); in-toto attestations signed through Sigstore |
| Vulnerability handling and disclosure | ISO/IEC 30111:2019; ISO/IEC 29147:2018 |

## 3. ARFA 1.3 Principles (re-grounded)

Principle **names and intent are stable since 1.2**; ARFA 1.3 *refined* two of them (see the ARFA changelog under the table). Each principle is attached to its theoretical anchor.

| ID | Principle | Formal definition | Anchor & meaning |
| --- | --- | --- | --- |
| **P1** | Immutable State Transformation | `∀ s ∈ States, ∀ t ∈ Transforms: t(s) → s′, s ≠ s′, s.immutable` | Value Objects (Evans/Fowler) + functional update. **Caveat:** Entities legitimately mutate within their lifecycle (§5.3, §7); P1 governs *values*, not identities. |
| **P2** | Reactive Flow Composition | `Flow = f₁ ∘ f₂ ∘ … ∘ fₙ`, each `fᵢ : State → State` on the success track | Railway-oriented composition (Wlaschin), realized via the **ProcessorPipeline** + domain Result objects (§8.2); the failure track short-circuits. An optional functional `Result` (§8.6) may carry it; under L2 the carrier is `Promise`-wrapped. True async requires L2 (§4). |
| **P3** | Adaptive Context Awareness | `Context(t) = {metrics, conditions, history}(t) → Adaptation(t+1)` | A MAPE-K loop (Monitor–Analyze–Plan–Execute over shared Knowledge) with computational budgeting (`BudgetedAdaptiveContext`, E-012). Requires L2. |
| **P4** | Protocol Agnosticism | `∀ p ∈ Protocols: ARFA(data, p) → Result independent of p` | Hexagonal Architecture (Cockburn) + Dependency Rule (Martin). Domain never imports transport types; adapters live at the edge. Serves HTTP, gRPC, GraphQL, WebSocket, SSE, CLI. |
| **P5** | Continuous Observability | `∀ op: ∃ trace(op) ∧ ∃ metrics(op) ∧ ∃ structured_log(op) ∧ ∃ profile(op)` | OpenTelemetry-native. **Four signals:** logs, metrics, traces, profiles — correlated by trace/span IDs, with PII redaction (A09:2025). |

### 3.1 ARFA changelog (architecture-level)  *(distinct from the Spec errata)*

ARFA versions track the *architecture*, not the code-quality standard. Since the principles were first stated:

- **1.2 → 1.3** introduced the **conformance levels** L1/L2 (§4), added **computational budgeting** to P3 (`BudgetedAdaptiveContext`) and a **history policy** to P1's audit trail, expanded **P5 from three observability pillars to four signals** (added continuous *profiling*), and recast **P2** so composition is expressed over the success track and *realized* via the ProcessorPipeline with domain Result objects (the functional monad being optional, §8.6). These are the only ARFA-level changes; P1–P5 keep their names and intent.
- **No bump beyond 1.3 is warranted** by the V4.x Specification work: the error model, reconstitution, security, connascence, and aesthetics additions are *Specification*-level (how ARFA is applied), not architecture-level. ARFA remains **1.3**.

### 3.2 The Five Principles as a Layered System

P4 and P5 are *structural* (achievable everywhere); P1 is *foundational* (always required); P2 and P3 are *reactive* (need a persistent runtime). This layering is exactly the conformance-level split.

## 4. Conformance Levels (architectural)

> **Disambiguation.** ARFA levels (architectural capability) are **orthogonal** to OWASP ASVS levels (security assurance, §22). A component declares both.

| ARFA Level | Requires | Runtime | Typical use |
| --- | --- | --- | --- |
| **L1 — Structural** | P1, P4, P5 | PHP-FPM, CLI, any | REST APIs, web apps, queue jobs |
| **L2 — Reactive** | P1, P2, P3, P4, P5 | Swoole, FrankenPHP, ReactPHP, workers | Microservices, WebSocket, long-running daemons |

```json
{
  "extra": {
    "kariricode": {
      "arfa": { "version": "1.3", "level": 1 },
      "asvs": { "version": "5.0", "level": 2 },
      "spec": "4.4.0"
    }
  }
}
```

`spec` is **RECOMMENDED**: it records the Specification version the component was verified against (E-044). Gate G4 (§29.3) still requires only `arfa.level` and `asvs.level`.

> **Open decision (E-060).** ARFA 1.3 defines its levels by capability, not by principle set: its level 1 (*Core*) already runs a synchronous pipeline and evaluates adaptive rules after each request on any PHP 8.4 runtime; level 2 (*Reactive*) adds a Future-based pipeline over a non-blocking event loop; level 3 (*Full*) adds worker mode, WebSocket and SSE streaming, and adaptation across requests. This section ties P2 and P3 to L2 (§3.2) and places WebSocket at L2. The numbers 1 and 2 are shared, and level 3 exists only in ARFA 1.3. Reconciling the two texts is the author's decision (proof checklist F7); until then nothing changes for components, and gate G4 (§29.3) still requires only a declared `arfa.level`.

---

---

*KaririCode Specification **V4.4.0** — ARFA 1.3. Module: Part I — Foundations. Part of the KaririCode Specification V4.4.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
