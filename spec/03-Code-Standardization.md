# KaririCode Specification V4.7.0 — Part III — Code Standardization

> **KaririCode Specification V4.7.0 · ARFA 1.3** — §13–§19: Complexity Budgets and Algorithmic Cost, Method Design, Connascence, Naming, Documentation, Antipatterns, Testing. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 13. Complexity Budgets  *(resolves E-017)*

Enforced by static analysis in the quality gate (§29). Ceilings, not targets; lower is better.

| Metric | Budget | Source |
| --- | --- | --- |
| Cyclomatic complexity / method | ≤ 10 | McCabe (1976) |
| Cognitive complexity / method | ≤ 15 | Campbell/SonarSource (2018) |
| Nesting depth | ≤ 3 | — |
| Parameters / method | ≤ 4 (else Parameter Object) | Martin |
| Public methods / class | ≤ 10 (soft; judge by responsibility) | Ousterhout |
| Return points | Prefer few; guard clauses welcome | — |

**Why both metrics?** Cyclomatic counts independent paths (test-effort proxy); cognitive weights nesting and flow breaks (readability proxy). A flat 12-arm `match` is a lookup, low-cognitive and acceptable: it counts once (§13.1). Deep nesting is high-cognitive — not.

### 13.1 How the budgets are measured  *(E-051)*

Budgets are measured on the syntax tree of `src/`, never estimated. The reference measurement is KaririCode Devkit's `kcode complexity` together with PHPStan's cognitive-complexity rule (`tomasvotruba/cognitive-complexity`, limit 15 per function); another tool conforms when it counts the same way.

- **Cyclomatic:** 1, plus one for each `if`, `elseif`, `for`, `foreach`, `while`, `do`, `catch`, each `case` and `default` of a `switch`, each ternary, `??`, `&&`, `||`, `and`, `or` and `xor`, and **one for each `match` expression, whatever its number of arms**.
- **Nesting:** one level for each `if`, loop, `switch`, `try` or `match` body, counted from the method body (depth 0); `elseif` and `else` add none.
- **Parameters:** every parameter of every method, constructors included, except the constructor of a `readonly class` whose parameters are all promoted: that class *is* the Parameter Object the budget asks for.
- **Public methods:** reported, never failed (soft budget).

Counting a `match` once departs from McCabe on purpose: counted arm by arm, the flat 12-arm `match` above scores 12 and breaches the ≤ 10 budget that calls it acceptable. Each arm still needs a test (§19.4, §19.5).

### 13.2 Legacy breaches

New and modified code meets the budgets at once. A breach in existing code may be listed in a committed baseline (`tools/complexity-baseline.json`), per metric, each entry with its reason. The baseline only shrinks: an unlisted breach fails, and so does an entry that no longer breaches. Raising a budget, or listing new code, is not a fix (§19.7).

### 13.3 Algorithmic cost  *(E-067)*

A loop can pass every budget above and still cost the square of its data. Three such forms are rules, because a measurement proves each (proof checklist B9 to B11):

| Rule | A loop that | Instead |
| --- | --- | --- |
| `KC-PERF-001` | calls `in_array()` or `array_search()` on an array it appends to, with `$a[] =` or `array_push()` | keep the seen values as keys and test them with `isset()` |
| `KC-PERF-002` | rebuilds an array with `$a = array_merge(..., $a, ...)`, in any argument position | collect the parts and merge them once: `array_merge(...$parts)` |
| `KC-PERF-003` | drains a queue with `array_shift($a)` in a `while` or `do` whose condition reads `$a` | read the queue through an index that moves forward, or use `SplQueue` |

- **Scope.** A loop is its body and, for `while` and `do`, its condition; a closure, an arrow function, a function or a class declared in it is not. A rule follows an array by its access path only, a variable or a property of `$this`, so a finding never rests on a guess about aliasing. `KC-PERF-001` skips an array that a statement of the body sets to a value that does not read it, such as `$seen = [];`: the array starts again on each iteration.
- **A rule needs a proof.** A form becomes a rule only with two workloads, the form it flags and the remedy, whose instructions are counted as §13.4 counts them at n, 2n and 4n, in the modes `plain`, `opcache` and `jit`, with PHP run without its configuration files (`php -n`) and the cycle collector off. At both doublings `log2(count(2n) / count(n))` is **≥ 1.8** for the flagged form and **≤ 1.2** for the remedy. CI repeats the proof. A cost that grows by a constant factor, however large, is not a rule.
- **Legacy findings.** New and modified code has no finding. A finding in existing code may be listed in a committed audit baseline, keyed `<rule>:<file>:<line>:<occurrence>`, each entry with its reason; `devkit.php` names it under `performance.audit_baseline`. The baseline only shrinks: an unlisted finding fails, and so does an entry that no finding of a scanned file matches (§13.2).

The reference implementation is KaririCode Devkit's `kcode perf:audit`, which runs the proofs in its CI (its SPEC-015 and ADR-027); another tool conforms when it reports the same forms.

### 13.4 Measured performance  *(E-068)*

A performance number is the time or the instructions some work costs. It is measured as `kariricode/parser` measures its parse (its ADR-021): the instructions, which a gate keeps from growing, and the time, which alone backs a claim of speed.

- **Steady pass.** Valgrind's Cachegrind (`--tool=cachegrind --cache-sim=no`) counts the instructions of a run of `warmup + 2` passes less those of a run of `warmup + 1` passes; a benchmark is a script that takes its number of passes first, and `warmup` is 1 unless the benchmark says otherwise. Counts are deterministic for one PHP build, so a run needs no repeats.
- **Mode.** A count or a time names its mode: `plain` (without OPcache), `opcache` (OPcache without the JIT) or `jit` (OPcache with the tracing JIT). The gate measures `opcache` and `jit` unless the component names others.
- **An uninstrumented run.** PCOV and Xdebug are off, `XDEBUG_MODE=off` included. Each counted run records the PHP version, whether OPcache and the JIT were on, the runs of the cycle collector and whether an extension instrumented it, and a run whose record contradicts its mode is refused: an enabled PCOV turns the JIT off with no more than a startup warning, and the collector runs when its root buffer fills, at sizes unrelated to the algorithm.
- **The gate.** A component that states a performance number (§17.4) declares the benchmarks behind it in `devkit.php` under `performance.benchmarks` and commits the instruction baseline of every lane, one benchmark in one mode, written by one run on one PHP build and changed only by a reviewed commit. A lane more than the tolerance above its baseline fails; the tolerance is **1%** unless the component sets another, at most 50%. A lane the baseline lacks, or an absolute count measured on another PHP version than the baseline's, cannot be decided, and the gate does not pass, as an `incomplete` check does not (§24.1). A benchmark may name a reference measured in the same run; it is then compared by ratio, so that a new PHP build moves both sides of it.
- **Time.** Instructions do not measure time: the parser ran 8 to 10% fewer instructions than nikic/php-parser and took 7 to 19% more time. A claim of speed rests on times, from an uninstrumented run in a named mode, with the number of samples and the statistic kept, such as the fastest or the median. A time on one machine moves from run to run, by ±20% between the parser's rounds and by up to a quarter between `kariricode/observability`'s runs, so times are compared only within one run, as ratios, and no gate holds a time against a committed number.

The reference implementation of the gate is `kcode perf:cachegrind`, whose evidence is the record §17.4 and §29.4 ask for. Devkit takes no times; the parser's competition (`tools/quality/parser-competition.py`) times its engines in this way.

## 14. Method & Module Design — Martin × Ousterhout Synthesis  *(resolves E-018)*

- **Decompose for clarity, never to hit a line count.** Extract when a method earns a meaningful name or removes duplication — not because a body exceeds *N* lines (Ousterhout on "shallow methods" and "classitis").
- **Prefer deep modules:** a small interface hiding substantial, cohesive implementation. A 120-line method with one responsibility and a clear contract can beat six 20-line fragments only meaningful when read together.
- **Guard clauses over nested conditionals.** Return early on precondition failure; keep the happy path un-indented.
- **One level of abstraction per method** (Martin) — don't mix orchestration with low-level string fiddling.

**When to split (any one suffices):** more than one reason to change (SRP); a section needs a comment to be understood (extract it, name it the comment); a branch exceeds ~10 lines; a complexity budget is exceeded.

**Naming the extract:** the *why*, not the *what* — `calculateLateFee()`, not `processStep2()`.

## 15. Connascence — the Coupling Metric  *(resolves E-016)*

Coupling is measured, not hand-waved (Page-Jones). Two elements are *connascent* if changing one forces changing the other. Strength increases down each list.

**Static (in source):** 1. Name · 2. Type · 3. Meaning (*magic `0=inactive`* → enum) · 4. Position (*arg order* → named args / Parameter Object) · 5. Algorithm (*shared algorithm both sides must match*).

**Dynamic (runtime, stronger/worse):** 6. Execution (call order) · 7. Timing · 8. Value (*several values must change together* → enforce in one Aggregate, §7) · 9. Identity (*same instance required*).

**Two rules.**

- **Degree:** when refactoring, move toward weaker connascence (up the list).
- **Locality:** stronger connascence is tolerable only when elements are close (same method > class > package > across packages). Across a component's **public API, only Name and Type are permitted**.

## 16. Naming Conventions

### 16.1 Boolean prefixes

| Prefix | Semantics | Example |
| --- | --- | --- |
| `is` | current state/identity | `isActive()`, `isTerminal()` |
| `has` | possession | `hasPermission()` |
| `can` | capability | `canRetry()` |
| `should` | conditional decision | `shouldRetain()` |
| `was` | past state | `wasAcknowledged()` |
| `needs` | requirement | `needsAuthentication()` |

### 16.2 Methods — and Command–Query Separation (Meyer)

A method either **does** (command, returns `void`/`Result`) or **answers** (query, returns a value, no side effects) — never both.

| Pattern | When | Example |
| --- | --- | --- |
| `verbNoun()` | command with target | `confirmOrder()` |
| `processVerb()` | pipeline step | `processTransition()` |
| `parseType()` | string → typed value | `parseChannelType()` |
| `toFormat()` | typed → external repr | `toDdl()` |
| `withProperty()` | immutable copy | `withStatus()` |

### 16.3 Classes

| Category | Pattern | Example |
| --- | --- | --- |
| Service | VerbNoun + scope | `ProviderResolver` |
| Repository | EntityRepository | `OrderRepository` |
| Value Object | DomainConcept | `EmailAddress`, `Money` |
| Event (past tense) | PastParticiple | `OrderConfirmed` |
| Command (imperative) | Verb | `DispatchEmail` |
| Exception | Problem + Exception | `ProviderUnavailableException` |
| Interface | capability, **no suffix** | `Cache`, `Dispatcher` |

> **Carve-out (E-035, E-043).** A *base/marker contract* that exists only to be extended or type-checked **may** carry the `Interface` suffix when no clean unsuffixed noun exists and the bare word collides with a language or core type. KaririCode's own `Contract\Exception\ExceptionInterface` is the sanctioned case: `Exception` is taken by PHP core, so the base contract keeps the suffix. This carve-out is narrow: it covers root contracts only, never ordinary capability interfaces (`Cache`, not `CacheInterface`). PHP-FIG's naming bylaw, which suffixes *every* interface, binds only code released by PHP-FIG: KaririCode diverges on purpose for its own interfaces, while the `Psr\*` interfaces it implements keep their names and are ignored by the naming check.
>
> **Open decision (E-043).** The ecosystem does not apply this rule uniformly: `kariricode/contract ^4.1` (Configurator ADR-007) introduced `EnvironmentResolverInterface`, `ValueProcessorInterface` and `ConfigProviderInterface` and deprecated their unsuffixed aliases, while component-local interfaces (`Loader`, `MergeStrategy`) stay unsuffixed. Until the author decides which convention governs `kariricode/contract`, the naming check *reports* suffixed `KaririCode\Contract\*` interfaces without failing; component-local interfaces are enforced.

## 17. Documentation Standard  *(resolves E-005, E-018, E-062)*

Documentation is held to the rule of the whole specification: **verified, not asserted**. It is scored by **content**, not length (E-005). Its examples run, its numbers say how they were measured, it states what a component does not do and what its version number promises, and it is written for two readers at once: a person, and a tool (a search engine, an IDE, a coding agent).

### 17.1 Docblocks: the reference  *(E-065)*

The docblock of a public type, and of a public member with domain semantics, is its reference. It is conformant when it satisfies five binary criteria. The first is its summary; the other four are labelled paragraphs, which a tool finds by their label (the portal shows them as the declaration's contract, example and references):

| Criterion | Written as | Content |
| --- | --- | --- |
| **C1 Domain role** | the summary, its first sentence | the business purpose, not "Represents a X" |
| **C2 Non-obvious preconditions** | `Preconditions:` and `Thread-safety:` | ordering, nullability, units, ranges; what concurrent use allows |
| **C3 Side effects** | `Side effects:` | writes, events, outbound calls, process state; `none.` for a pure type |
| **C4 Usage example** | `Example:` | one per public class (§17.3) |
| **C5 References** | `References:` | ADR, SPEC, RFC or paper where relevant, by identifier (§17.5) |

**What to comment (Ousterhout corrective).** Comments add what code cannot express: the *why*, the invariant, the rejected alternative, cross-cutting context. They must not restate code. Self-evident members are not documented; members with domain semantics are. Tags carry what a signature cannot: generic and array-shape types (`@template`, `@param`, `@return`), the meaning of a value, and when an exception is thrown (`@throws`).

**Tier.** A public type carries exactly one of `@api`, `@experimental` or `@internal`, which says what its version number promises (§32.3).

### 17.2 Four kinds of document  *(E-062)*

A reader comes to learn, to get a task done, to look a fact up, or to understand a decision. Each need has its own kind of document (Procida's *Diátaxis*), and a document serves one of them:

| Kind | Serves | Where | Required |
| --- | --- | --- | --- |
| **Tutorial** | learning: a first working result, step by step | the README's *Usage*; longer ones in `docs/tutorials/` | *Usage*, with an example that runs |
| **How-to guide** | a task, for a reader who knows the basics | `docs/how-to/` | when the tasks of the `@api` surface do not fit in the README |
| **Reference** | facts: every public type and member | the docblocks (§17.1), published by the portal | always |
| **Explanation** | understanding: why it is built this way | ADRs (`docs/adr/`), specifications (`docs/spec/`), `docs/explanation/` | an ADR for each consequential decision |

**Required documents.** A `README.md` in the layout of KaririCode Devkit's README standard, with these sections: *Usage* (the first example a reader can paste and run), *Limits* (§17.4), *Conformance* (the Spec version and the ARFA and ASVS levels declared per §4, with links to the ASVS map in `SECURITY.md` and to the quality record), *Compatibility* (§32.3) and *Security* (§24.5); `SECURITY.md` (§24.5); `LICENSE`; the quality record of the release (§29.4).

### 17.3 Examples run  *(E-063)*

An example is a claim about the code, so it is executed. Every PHP example in `README.md`, in `docs/**/*.md` and in a fenced `php` block of a docblock runs in a fresh PHP process, after the package's Composer autoloader and, when the package has one, `tests/Documentation/prelude.php` (the fixtures its examples share), with `zend.assertions=1` and `assert.exception=1`. It passes when it exits 0. An `assert()` in an example is therefore a test, and an output the text promises is asserted, not left in a comment.

- **Fragments.** An example that cannot run alone (a `catch` clause, one array item, a class body) opens with the line `// illustrative`, a reason may follow, and it is not run. The marker stays visible, so the reader knows the example is a sketch, as rustdoc's `ignore` does with its reason in plain sight.
- **Short form.** C4's short form, `Example:` followed by one expression on the same line or by an indented block, is a sketch and is not executed. An example meant to run is a fenced `php` block; the example of an `@api` type is one.
- **Decision records.** The examples of `docs/adr/` are exempt: a decision record keeps the code as it was when the decision was taken, rejected alternatives included, and an accepted record is not edited.

### 17.4 Evidence and limits  *(E-066)*

- **A number names its measurement.** A speed, a ratio, a size or a count in documentation names how it was measured (the benchmark or command, the PHP version, the machine, the revision) or links to the record that does: an ADR, the quality record (§29.4). A number without one is removed (E-037). A performance number also names its mode and is measured as §13.4 says: a claim of speed rests on times, and the instructions behind the number are gated.
- **A claim can be checked, or is not made.** "Faster than", "secure", "zero-cost" and "production-ready" follow the same rule.
- **Limits are declared.** The README's *Limits* section says what the component does not do, what it does not support and its known weaknesses, each with the issue or ADR that tracks it, so a reader learns them before production does.

### 17.5 For people and for tools  *(E-065)*

Documentation is read by people and by tools: search and answer engines, IDEs, coding agents. One Markdown source serves both:

1. A document opens with its level-1 heading and a paragraph that says what it is. Headings name their content ("Retry a failed call", not "Notes").
2. Every code fence names its language: `php`, `bash`, `json`, and `text` for diagrams and trees.
3. A cross-reference uses an identifier a tool can resolve: `§N` and `E-NNN` for this specification, `ADR-NNN` and `SPEC-NNN` for a component's records, a fully qualified type name, `Type::method()` for a member, `{@see …}` inside a docblock.
4. Nothing is said only in an image: a diagram is text (Mermaid or ASCII), or its text stands next to it.
5. **Language.** English prose. Domain terms without an English equivalent are quoted: `"régua"`, `"CNPJ"`, `"carimbo do tempo"`.

The portal, kariricode.org, renders docblocks as §17.1 describes and publishes every page with its Markdown and an `llms.txt` index (llmstxt.org); a component does not repeat that work.

### 17.6 Machine checks  *(E-052, E-063)*

Tools check what is mechanical; a reviewer judges C1–C5, the README sections and whether each document serves its kind:

| Check | KaririCode Devkit |
| --- | --- |
| `README.md`, `LICENSE` and `composer.json` exist | `kcode docs:verify` |
| fences close, local links resolve | `kcode docs:lint` |
| heading anchors resolve | `kcode docs:references` |
| how much of the public API carries a docblock | `kcode docs:coverage` |
| PHP examples parse | `kcode docs:examples:verify` |
| PHP examples run (§17.3) | `kcode docs:examples:run` (since Devkit 1.6.0) |

`kcode docs:quality` aggregates the first five. Gate G2 (§29.3) stays *Partial*: its automated part fails on a missing document, a broken link or anchor, or an example that does not parse or does not run.

## 18. Prohibited Antipatterns

Zero tolerance; validated by conformance tests (§29.2).

| Antipattern | Why | Correct alternative |
| --- | --- | --- |
| `toArray()` / `fromArray()` | breaks encapsulation, loses types | public readonly properties |
| `jsonSerialize()` | same as `toArray()` (E-001) | `SerializableData` + `json_encode()` |
| Zero-argument `getX()` accessors and `setX()` mutators over stored state | ceremony without value; setters reopen mutation | `public readonly`, `private(set)`, or an interface property `{ get; }`; derived values are named queries (`domain()`, `isGranted()`) |
| Property hook on a `readonly` property or inside a `readonly class` | compile error on PHP 8.4 and 8.5 (§11) | a query method, or the alternative VO form (§5.2) |
| `…Interface` suffix on capability interfaces | interfaces *are* contracts | `Cache`, not `CacheInterface` — **except** sanctioned base/root contracts (§16.3 carve-out, e.g. `ExceptionInterface`) |
| `Manager`/`Helper`/`Util` | vague names hide SRP violations | specific noun: `CachePool` |
| Separate `Factory` wrapping `new` | indirection without value | constructor / named constructor |
| Deep inheritance (> 2 levels) | fragile base class | composition + interfaces (GoF) |
| Anemic entity (data, no behavior) | logic leaks into services | put behavior with its data (Fowler) |
| Primitive obsession | illegal states representable | value objects (§6) |
| Magic numbers / string flags | Connascence of Meaning (§15) | typed constants / enums |
| Exceptions for **expected** outcomes (validation, authz, declined payment) | hides a normal branch the caller must handle | domain Result object (§8.2) — *not* for state-guard breaches/infra, which throw (§8.1) |
| A named constructor that takes the message (`$reason`, `$rule`, `$detail`) | the caller writes the text: the class stops stating its rules, and rejected values reach the message (E-047) | one named constructor per rule, with a fixed text (§8.4) |
| An exception built by a method outside its hierarchy (`private function malformed(): FrameException`) | every failure it builds reports that method's line, and the throw site hides which failure it is | a named constructor called at the throw site (§8.4) |
| A client-fault family for what a dependency answered | an edge answers a fault of the server with a 4xx and shows its message; a circuit breaker does not count it | `Runtime`, `DeadlineExceeded` or `Configuration` (§8.4) |
| An inline override that silences an analyser (`@var` on an expression, `assert()`, a cast) | hides the defect the finding names, as a baseline would | fix the type at its source; a documented tool limitation only (§29.1) |
| `catch` that fails open | A10:2025 vulnerability | fail closed (§8.3) |
| Mutable `static`/global state | cross-request/coroutine leak at levels 2 and 3 (A01) | request/coroutine-scoped state via container (§12) |
| Hardcoded secrets | A03/A04:2025 | Dotenv / secret store (§23.5) |
| Arrays as domain return types | no type safety | value objects / DTOs |
| God object judged by lines alone | wrong metric | judge by responsibilities & interface (Ousterhout) |

## 19. Testing Standard  *(NEW, resolves E-028)*

Quality is verified, not asserted (E-006). Testing is itself specified.

### 19.1 Test layers (the `tests/` tree)

- **Unit** — one class in isolation; doubles only at architectural seams (interfaces). Pure value objects/entities use no doubles.
- **Integration** — a component against real adapters (real DB in a container, real filesystem); verifies wiring, SQL, serialization.
- **Conformance** — automated enforcement of this specification (§29.2): antipatterns, naming, complexity, fail-closed, connascence, mutable-static prohibition.

### 19.2 Doubles policy

Prefer real objects. Use a double only to cross an I/O or non-deterministic boundary (clock, network, DB, randomness). Mock **interfaces, never concrete classes**; no partial mocks of the class under test. `Clock` and `RandomBytes` abstractions in `Contract` make time and randomness injectable, hence testable (these abstractions are listed in §31).

### 19.3 Property-based testing (pairs with §6)

Where a value object claims an invariant ("a `Percentage` is always 0–100"), assert it with property-based tests over generated inputs, not only examples. This directly validates *make illegal states unrepresentable*.

### 19.4 Mutation testing

Coverage measures lines executed, not assertions that matter. A mutation-testing gate (Infection, run as `kcode run infection`) guards against vacuous tests. **MSI ≥ 80% and covered-code MSI ≥ 80%** (mutation score indicator; Infection's `minMsi` and `minCoveredMsi`) on core domain code. Never narrow the mutated source, drop mutators or lower a threshold to raise the score: an escaped mutant is killed by a new test, or recorded as equivalent with its reason.

### 19.5 Coverage

Line/branch coverage is a **floor** (≥ 90% domain, ≥ 80% overall), never the goal; MSI and conformance carry the real weight. The floor is checked by the coverage row of §29.1 and reported in the quality record (§29.4).

### 19.6 Dev/test dependencies are exempt from the zero-dependency rule

The zero-dependency mandate (§20.4, §31) governs **runtime** code only. The QA toolchain (PHPUnit, PHPStan, Psalm, PHP-CS-Fixer, Infection, a property-testing library) is permitted and expected, and never ships in the runtime classmap. It is provisioned **outside** the component (E-050): KaririCode Devkit installs it into `.kcode/` from `devkit.php`, which pins each tool's exact version, and from the committed `devkit.lock` (`kcode init --lock`), which pins the resolved graph of their dependencies. The component's own graph stays small, and the toolchain lock is audited like the runtime lock (§24.2). `require-dev` holds only libraries the suites themselves use, such as a PSR-7 implementation or a reference implementation for differential tests.

### 19.7 Adoption phasing

New and modified code must meet §19.3–19.5 immediately. Legacy components get a defined grace window to reach the MSI target, tracked per component; the conformance and fail-closed suites (§29.2, §24) are **not** subject to grace and apply at once.

---

---

*KaririCode Specification **V4.7.0** — ARFA 1.3. Module: Part III — Code Standardization. Part of the KaririCode Specification V4.7.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
