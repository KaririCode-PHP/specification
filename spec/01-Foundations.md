# KaririCode Specification V4.10.0 — Part I — Foundations

> **KaririCode Specification V4.10.0 · ARFA 1.3** — §1–§4: Philosophy, Literature Map, ARFA Principles, Conformance Levels. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 1. Philosophy

**Axiom (unchanged).** *Type-Safety > Performance Raw.* Prefer failures the compiler or a static analyzer can catch over failures that reach production.

**Its price, measured (E-083).** Scalar parameter and return types cost no instructions once OPcache is on, and 21% of a call without it. A class type makes a call cost 1.38 to 2.84 times the instructions of an untyped one, about 9 ns with OPcache and 20 ns under the JIT, and a typed property write 1.37 to 5.09 times an untyped one, about 3 and 7 ns (proof checklist B21). A loop that needs those nanoseconds removes calls, never types (§13.5).

Three governing maxims, in priority order:

1. **Make illegal states unrepresentable** (Minsky, in the ML/OCaml tradition; popularized for DDD by Wlaschin). The strongest validation is a type that *cannot* hold an invalid value: an `EmailAddress` that exists is valid by construction. This subsumes most defensive checking.
2. **Prefer deep modules** (Ousterhout, *APoSD*). A module's worth is its functionality over its interface complexity. Favor simple interfaces over many tiny classes; decomposition is a means to clarity, never an end. This tempers — without contradicting — Martin's "small functions."
3. **Reduce complexity, where complexity = dependencies + obscurity** (Ousterhout). Every rule below lowers one of these two.

### 1.1 Trade-offs Accepted

| Trade-off | Cost | Benefit | Literature |
| --- | --- | --- | --- |
| Immutability by default | an update through a wither costs 5 to 7 times a setter, 11 to 15 times for ten properties (1,150 to 4,900 more instructions); small where updates are few, as for most value objects (E-084) | No data races, full auditability | Fowler, *Value Object* |
| Verbosity at boundaries | More code | Clarity, IDE support, illegal states excluded | Minsky; Wlaschin |
| Domain Result objects over exceptions (for expected outcomes) | Ceremony on the happy path | A normal failure branch can't be silently dropped (A10:2025); a returned failure costs a fraction of a thrown one (§8.1) | Wlaschin; Meyer |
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
| Choosing a name: concepts, one word per concept, the grammar of the kind (§16.0) | Dror G. Feitelson et al., "How Developers Choose Names" (*IEEE TSE*, 2022); Florian Deissenboeck & Markus Pizka, "Concise and Consistent Naming" (*Software Quality Journal*, 2006) |
| Linguistic antipatterns: names that contradict their declarations (§18) | Venera Arnaoudova, Massimiliano Di Penta & Giuliano Antoniol (*Empirical Software Engineering*, 2016) |
| Reading Boolean conditions: negations, `\|\|` against `&&`, named intermediate results, confusing patterns (§25) | Aviad Baron et al. (EASE 2024); Baron & Feitelson (*Empirical Software Engineering*, 2026); Roee Cates, Nadav Yunik & Feitelson (ICPC 2021); Dan Gopstein et al., "Understanding Misunderstandings in Source Code" (ESEC/FSE 2017) |
| Measurement bias from the environment of a run (§13.4) | Todd Mytkowicz et al., "Producing Wrong Data Without Doing Anything Obviously Wrong!" (ASPLOS 2009) |
| Hexagonal Architecture (Ports & Adapters) → Protocol Independence (P4) | Alistair Cockburn (2005) |
| Autonomic feedback loop (MAPE-K) → Metric-Driven Adaptive Control (P3) | IBM, *Architectural Blueprint for Autonomic Computing* (2003) |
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

Names and formal definitions are those of the ARFA 1.3 text (`arfa/`); ARFA 1.3 renamed P3 and P4 and kept their intent (E-061). KaririCode additions are marked as such. Each principle is attached to its theoretical anchor.

| ID | Principle | Formal definition | Anchor & meaning |
| --- | --- | --- | --- |
| **P1** | Immutable State Transformation | `∀ s ∈ States, ∀ t ∈ Transforms: t(s) → s′, s ≠ s′, s.immutable` | Value Objects (Evans/Fowler) + functional update. **Caveat:** Entities legitimately mutate within their lifecycle (§5.3, §7); P1 governs *values*, not identities. |
| **P2** | Reactive Flow Composition | `Flow = f₁ ∘ f₂ ∘ … ∘ fₙ`, each `fᵢ : State → State` on the success track | Railway-oriented composition (Wlaschin), realized via the **ProcessorPipeline** + domain Result objects (§8.2); the failure track short-circuits. An optional functional `Result` (§8.6) may carry it; at level 2 the carrier is a `Future`/`Promise`; true async requires level 2 (§4). |
| **P3** | Metric-Driven Adaptive Control | `Control(t) = {metrics(t), thresholds, rules} → Reconfiguration(t+1)` | A MAPE-K loop (Monitor–Analyze–Plan–Execute over shared Knowledge) of explicit threshold rules: heuristic and auditable, not a learning system. KaririCode budgets its cost (`BudgetedAdaptiveContext`, E-012). Per request at level 1; across requests only at level 3 (§4). |
| **P4** | Protocol Independence | `∀ p ∈ Protocols: ARFA(data, p) → Result independent of p` | Hexagonal Architecture (Cockburn) + Dependency Rule (Martin). Domain never imports transport types; adapters live at the edge. Serves HTTP, gRPC, GraphQL, WebSocket, SSE, CLI. |
| **P5** | Continuous Observability | `∀ op: ∃ trace(op) ∧ ∃ metrics(op) ∧ ∃ log(op)` | OpenTelemetry-native. ARFA requires three signals; KaririCode adds continuous profiling as a fourth (`∧ ∃ profile(op)`, E-038), all correlated by trace/span IDs, with PII redaction (A09:2025). |

### 3.1 ARFA changelog (architecture-level)  *(distinct from the Spec errata)*

ARFA versions track the *architecture*, not the code-quality standard. Since the principles were first stated:

- **1.2 → 1.3**, in ARFA's own list of changes: three conformance levels, Core, Reactive and Full (§4); copy-on-write in place of claimed structural sharing; history completeness tied to a configurable retention policy (`RetentionPolicy`: Full, Bounded, Sampled, Disabled); *metric-driven heuristic control* in place of "ML-based optimization", which renamed P3 to Metric-Driven Adaptive Control; non-blocking runtimes required at the Reactive and Full levels; methodology-relative performance bounds in place of absolute figures. The 1.3 text also names P4 *Protocol Independence*.
- **KaririCode requirements beyond ARFA 1.3** (Specification-level, not architecture): continuous *profiling* as a fourth P5 signal (E-021, E-038); a budgeted adaptive loop (`BudgetedAdaptiveContext`, E-012); composition over the success track, realized through the ProcessorPipeline with domain Result objects (the functional monad being optional, §8.6). Moving any of them into ARFA itself would be an ARFA change, decided by its author (E-061).
- **No bump beyond 1.3 is warranted** by the V4.x Specification work: the error model, reconstitution, security, connascence, and aesthetics additions are *Specification*-level (how ARFA is applied), not architecture-level. ARFA remains **1.3**.

### 3.2 The Five Principles as a Layered System

P1 is *foundational* and P4 and P5 are *structural*: every level requires them. P2 and P3 exist at every level and deepen with the runtime: at level 1 a pipeline runs synchronously and adaptive rules see one request; level 2 makes composition asynchronous; level 3 keeps metrics and adapts across requests in a worker process. This layering is the conformance-level split (§4).

## 4. Conformance Levels (architectural)

> **Disambiguation.** ARFA levels (architectural capability) are **orthogonal** to OWASP ASVS levels (security assurance, §22). A component declares both.

| ARFA level | Adds | Runtime | Typical use |
| --- | --- | --- | --- |
| **1 — Core** | Immutable state (P1); synchronous pipeline composition (P2); protocol independence (P4); per-request observability (P5); adaptive rules evaluated per request (P3, recommended); no external runtime dependency | Any PHP 8.4 runtime: PHP-FPM, mod_php, CLI | REST APIs, web apps, queue jobs |
| **2 — Reactive** | Future/Promise composition (asynchronous P2) over a non-blocking event loop, a declared dependency; concurrent pipeline execution; non-blocking I/O drivers only | Revolt with Fibers (Amp v3), Swoole or OpenSwoole coroutines | Concurrent I/O within one request |
| **3 — Full** | Worker mode; WebSocket, SSE and streaming; metrics kept and adaptation applied across requests (P3 across requests) | Swoole, RoadRunner, FrankenPHP in worker mode, Amp HTTP Server | Long-lived processes, streaming, microservices |

Each level contains the one before (ARFA 1.3, section 6; E-060). At every level, a timestamp of ARFA 1.3, section 4.2.1, is the nanoseconds since the Unix epoch at the precision of the wall clock the runtime reads: microseconds in PHP, so its last three digits are zero. A monotonic clock (`hrtime()`) times durations and never stands in for it (E-071). KaririCode requires P5 at every level, where ARFA only recommends it at Core. A component declares the level of the runtime its own code needs, not that of the application around it: a library that runs under PHP-FPM declares 1 even when an application runs it in a worker, and §12 keeps it correct there.

```json
{
  "extra": {
    "kariricode": {
      "arfa": { "version": "1.3", "level": 1 },
      "asvs": { "version": "5.0", "level": 2 },
      "spec": "4.10.0"
    }
  }
}
```

`spec` is **RECOMMENDED**: it records the Specification version the component was verified against (E-044). Gate G4 (§29.3) still requires only `arfa.level` and `asvs.level`.

---

---

*KaririCode Specification **V4.10.0** — ARFA 1.3. Module: Part I — Foundations. Part of the KaririCode Specification V4.10.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
