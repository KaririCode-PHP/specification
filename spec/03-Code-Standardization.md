# KaririCode Specification V4.11.1 — Part III — Code Standardization

> **KaririCode Specification V4.11.1 · ARFA 1.3** — §13–§19: Complexity Budgets and Algorithmic Cost, Method Design, Connascence, Naming, Documentation, Antipatterns, Testing. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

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

**Why both metrics?** Cyclomatic counts independent paths (test-effort proxy); cognitive weights nesting and flow breaks (readability proxy). A flat 12-arm `match` is a lookup, low-cognitive and acceptable: it counts once (§13.1). Deep nesting is high-cognitive — not. Measured over the 15,250 methods of 58 repositories, the two rank methods almost alike (Spearman's ρ = 0.965) and still flag different methods at their limits: 48% of the cognitive breaches are cyclomatic ones. The cognitive budget catches nested logic, the cyclomatic one flat chains of conditions, each a path to test (E-086; proof checklist E30). Neither sees the shape of one condition: a chain of eight `||` costs one point of cognitive complexity (§25).

### 13.1 How the budgets are measured  *(E-051)*

Budgets are measured on the syntax tree of `src/`, never estimated. KaririCode Devkit's `kcode complexity` is the reference implementation of the architectural budgets. For cognitive complexity the numerical reference is `tomasvotruba/cognitive-complexity` version `1.3.0` (E-099), measured per method and named function with the ceiling of 15. An equivalent first-party DevKit scorer or another tool conforms only when its scores agree with that reference, including the boundary: 14 and 15 pass, 16 fails.

The cognitive score treats a homogeneous Boolean-operator run as one increment; a change of operator or a negated group starts another run. An `elseif` or `else` contributes one without increasing nesting of its own, and its children inherit the enclosing `if` level in this metric. An explicit `break` or `continue` operand, including 1, contributes one; a bare jump does not. Nested closures and arrow functions increase the cognitive depth, anonymous-class method bodies are traversed in the enclosing function, and recursive calls have no special increment in the numerical reference. These choices specify the reference behavior, not a claim that every implementation of the original metric gives the same scores.

A migration from an abandoned analyser requires reproducible differential evidence (representative syntax and actual component code), positive and negative threshold controls and mandatory execution in the applicable quality workflow. Existing independently applicable class and dependency-tree checks remain until equivalent controls are verified; the migration introduces no new baseline or suppression. The separate nesting budget below is unchanged. Transport of the four already recorded cognitive exceptions in §13.2 is governed exclusively by E-100; no other cognitive baseline or suppression is authorised.

- **Cyclomatic:** 1, plus one for each `if`, `elseif`, `for`, `foreach`, `while`, `do`, `catch`, each `case` and `default` of a `switch`, each ternary, `??`, `&&`, `||`, `and`, `or` and `xor`, and **one for each `match` expression, whatever its number of arms**.
- **Nesting:** one level for each `if`, loop, `switch`, `try` or `match` body, counted from the method body (depth 0); `elseif` and `else` add none.
- **Parameters:** every parameter of every method, constructors included, except the constructor of a `readonly class` whose parameters are all promoted: that class *is* the Parameter Object the budget asks for.
- **Public methods:** reported, never failed (soft budget).

Counting a `match` once departs from McCabe on purpose: counted arm by arm, the flat 12-arm `match` above scores 12 and breaches the ≤ 10 budget that calls it acceptable. Each arm still needs a test (§19.4, §19.5).

### 13.2 Legacy breaches

New and modified code meets the budgets at once. A breach in existing code may be listed in a committed baseline (`tools/complexity-baseline.json`), per metric, each entry with its reason. The baseline only shrinks: an unlisted breach fails, and so does an entry that no longer breaches. Raising a budget, or listing new code, is not a fix (§19.7).

**One-time transport of existing cognitive exceptions (E-100).** The ceiling remains 15. Only the four entries below, recorded as `complexity.functionLike` with count 1 in `kariricode/parser` at its verified signed tag `v5.0.0`, may be transported from the historical 1.2.0 analyser to the 1.3.0 numerical reference. The signed tag object is `34d089316f3c3fd7f576185fbe954e7f1ab5bb82`, naming source revision `aced41a78baa3545e7ca0b36a4ce6a9572e2bfe3`; the historical lock pins analyser source `b95cac90113161b6063919bcb5aa3a51ce2aedcf`. The 1.3.0 reference source is `3315ff25b2011ef1065277521744eba28769af09`.

| Fully qualified method | Path | Historical score | Reference ceiling | SHA-256 of method source | Lane |
| --- | --- | ---: | ---: | --- | --- |
| `KaririCode\Parser\Core\Lexer\PhpLexer::scanPhp` | `src/Core/Lexer/PhpLexer.php` | 55 | 71 | `3afc1a59e6a452fc3f306aed47056506de3ec90b5d45b04f552405c341bb7e8e` | `parser-nikic/opcache` |
| `KaririCode\Parser\Core\Lexer\NativeTokenStream::project` | `src/Core/Lexer/NativeTokenStream.php` | 46 | 62 | `f1f5fac6b584a12079c1885b00eb01a1193f0316cfa937a7032dc537ed83b924` | `parser-nikic/opcache` |
| `KaririCode\Parser\Core\Token\TokenCursor::join` | `src/Core/Token/TokenCursor.php` | 32 | 31 | `00db08b9156d923cc495fa03590509264fed92143d907a7d02a221a383ff3b3d` | `parser-nikic/opcache` |
| `KaririCode\Parser\Core\Parser\Pratt\ExpressionParser::parse` | `src/Core/Parser/Pratt/ExpressionParser.php` | 41 | 67 | `c18f0b3f33ba46a79badb7e828e4bd042d1245a7fc17b3ed3413a5a2215d04da` | `parser-nikic/opcache` |

The fingerprint covers the exact source bytes from the method declaration's first byte to its closing byte, inclusive, as reported by the PHP AST. The component's committed, per-metric baseline may activate only an exact row from this signed specification, with count 1 and reason `hot-path:parser-nikic/opcache`, citing Parser ADR-021 and the historical rationale. The unchanged workload `tools/quality/devkit-instructions.php` has SHA-256 `da45de9c0d48e5fa4326f3c68d62c57cbc35cb434c47c896125cad48a7056f9f`; its recorded instruction baseline `tools/quality/devkit-instructions.json` has SHA-256 `7b3a159bfc0feb6ce27fec93a1c2443c4f5292e74a06e5f8c4c73eb17386e68c`. The lane retains PHP 8.4.28, its 487750447 instruction reference, and the 1% tolerance. Demonstrated reach of each method and a passing formal lane for the exact candidate are required for admission; separate instrumented or timing diagnostics cannot replace it.

The first-party scorer reports the measured score and migrated exception distinctly, never as an unmeasured pass. Unknown or duplicate entries, an ambiguous or changed method identity, changed source fingerprint, increased score, missing lane or provenance, stale entry at or below 15, and an unlisted breach fail closed. A corrected method removes its entry; the set only shrinks. No file-wide ignore, newly listed method, change in the measured code, increase in a ceiling, change in benchmark or threshold, or removal of another applicable check is authorised. A component cannot activate the transport until an admitted DevKit release enforces it with positive and negative conformance controls and attested evidence of the exact revision.

### 13.3 Algorithmic cost  *(E-067)*

A loop can pass every budget above and still cost the square of its data. Eight such forms are rules, because a measurement proves each (proof checklist B9 to B11 and B16):

| Rule | A loop that | Instead |
| --- | --- | --- |
| `KC-PERF-001` | calls `in_array()` or `array_search()` on an array it appends to, with `$a[] =` or `array_push()` | keep the seen values as keys and test them with `isset()` |
| `KC-PERF-002` | rebuilds an array with `$a = array_merge(..., $a, ...)`, in any argument position | collect the parts and merge them once: `array_merge(...$parts)` |
| `KC-PERF-003` | drains a queue with `array_shift($a)` in a `while` or `do` whose condition reads `$a` | read the queue through an index that moves forward, or use `SplQueue` |
| `KC-PERF-004` | calls `array_unshift()` on an array it keeps | append with `$a[] =` and call `array_reverse()` once after the loop |
| `KC-PERF-005` | tests a key with `in_array($k, array_keys($map))` | `isset($map[$k])`, or `array_key_exists($k, $map)` when a value may be `null` |
| `KC-PERF-006` | drains a queue with `array_splice($a, 0, 1)` | read the queue through an index that moves forward, or use `SplQueue` |
| `KC-PERF-007` | rebuilds an array with the spread operator, `$a = [...$a, ...]`, the form of `KC-PERF-002` without `array_merge()` | `$a[] = $x`, or collect the parts and spread them once |
| `KC-PERF-008` | rebuilds an array with the union operator, `$a = $a + [...]` | `$a[$k] = $v` for a new key; test `array_key_exists()` first to keep an existing value, as the union does |

- **Scope.** A loop is its body and, for `while` and `do`, its condition; a closure, an arrow function, a function or a class declared in it is not. A rule follows an array by its access path only, a variable or a property of `$this`, so a finding never rests on a guess about aliasing. `KC-PERF-001` skips an array that a statement of the body sets to a value that does not read it, such as `$seen = [];`: the array starts again on each iteration.
- **A rule needs a proof.** A form becomes a rule only with two workloads, the form it flags and the remedy, whose instructions are counted as §13.4 counts them at n, 2n and 4n, in the modes `plain`, `opcache` and `jit`, with PHP run without its configuration files (`php -n`) and the cycle collector off. Each workload reads what its form builds, since OPcache removes an operator whose result is never read and the count would then measure a loop that does nothing (E-094). At both doublings `log2(count(2n) / count(n))` is **≥ 1.8** for the flagged form and **≤ 1.2** for the remedy. CI repeats the proof. A cost that grows by a constant factor, however large, is not a rule.
- **Legacy findings.** New and modified code has no finding. A finding in existing code may be listed in a committed audit baseline, keyed `<rule>:<file>:<line>:<occurrence>`, each entry with its reason; `devkit.php` names it under `performance.audit_baseline`. The baseline only shrinks: an unlisted finding fails, and so does an entry that no finding of a scanned file matches (§13.2).

The reference implementation is KaririCode Devkit's `kcode perf:audit`, which reports the eight forms and runs their proofs in its CI, `KC-PERF-004` to `KC-PERF-008` since Devkit 1.9.0 (its SPEC-015 and ADR-027, E-093); another tool conforms when it reports the same forms. `KC-PERF-004` to `KC-PERF-008` (E-080) were first proved on PHP 8.4 and 8.5 with the workloads kept in `KaririCode-PHP/examples` (`spec-experiments/SE-14-kc-perf-candidates`).

### 13.4 Measured performance  *(E-068)*

A performance number is the time or the instructions some work costs. It is measured as `kariricode/parser` measures its parse (its ADR-021): the instructions, which a gate keeps from growing, and the time, which alone backs a claim of speed.

- **Steady pass.** Valgrind's Cachegrind (`--tool=cachegrind --cache-sim=no`) counts the instructions of a run of `warmup + 2` passes less those of a run of `warmup + 1` passes; a benchmark is a script that takes its number of passes first, and `warmup` is 1 unless the benchmark says otherwise. Counts are deterministic for one PHP build, so a run needs no repeats: two runs of one lane differed by at most 21 instructions in 250 to 305 million. The size of the process environment can move a count by up to 0.05% (Mytkowicz et al., 2009), so a gate compares lanes run in one environment, as one CI job runs them (proof checklist B14).
- **Mode.** A count or a time names its mode: `plain` (without OPcache), `opcache` (OPcache without the JIT) or `jit` (OPcache with the tracing JIT). The gate measures `opcache` and `jit` unless the component names others.
- **An uninstrumented run.** PCOV and Xdebug are off, `XDEBUG_MODE=off` included. Each counted run records the PHP version, whether OPcache and the JIT were on, the runs of the cycle collector and whether an extension instrumented it, and a run whose record contradicts its mode is refused: an enabled PCOV turns the JIT off with no more than a startup warning, and the collector runs when its root buffer fills, at sizes unrelated to the algorithm.
- **The request path (E-078).** A component **on the request path**, whose code an application runs for every request it serves (HTTP messages, routing, the container, middleware dispatch, validation, serialization), keeps its speed with instruction lanes for its hot operations, whether or not it states a number: a time check cannot (below).
- **The gate.** A component that states a performance number (§17.4), or is on the request path, declares the benchmarks behind it in `devkit.php` under `performance.benchmarks` and commits the instruction baseline of every lane, one benchmark in one mode, written by one run on one PHP build and changed only by a reviewed commit. A lane more than the tolerance above its baseline fails; the tolerance is **1%** unless the component sets another, at most 50%. A lane the baseline lacks, or an absolute count measured on another PHP version than the baseline's, cannot be decided, and the gate does not pass, as an `incomplete` check does not (§24.1). A benchmark may name a reference measured in the same run; it is then compared by ratio, so that a new PHP build moves both sides of it.
- **Time.** Instructions do not measure time: the parser ran 8 to 10% fewer instructions than nikic/php-parser and took 7 to 19% more time. A claim of speed rests on times, from an uninstrumented run in a named mode, with the number of samples and the statistic kept, such as the fastest or the median. A time on one machine moves from run to run, by ±20% between the parser's rounds and by up to a quarter between `kariricode/observability`'s runs, so times are compared only within one run, as ratios, and no gate holds a time against a committed number. Nor can a time check stand in for the gate: on a shared runner, one sized to catch a 2% regression from 15 paired rounds raised a false alarm on identical code in 28 to 30% of its decisions and caught the regression in 50 to 70%, where the instruction gate decided every case (proof checklist B15).

The reference implementation of the gate is `kcode perf:cachegrind`, whose evidence is the record §17.4 and §29.4 ask for. Devkit takes no times; the parser's competition (`tools/quality/parser-competition.py`) times its engines in this way.

### 13.5 Measured hot paths  *(E-079)*

The forms this specification asks for cost nanoseconds, which a request never notices and a loop over large data multiplies. A loop is a **hot path** when a benchmark lane of §13.4 measures it, and only there may code trade a norm for the speed the lane shows.

- **Budgets.** A method may stay above a budget of §13 when splitting it would add a call per item of a hot path: an extracted method costs about 10 ns per call with OPcache and 4 ns under the JIT, 2.7 and 3.1 times the instructions of a tight loop's own work, and each further level multiplies the pass by 1.6 to 1.8 (proof checklist B17). Its ADR names the lane, and its entry in the complexity baseline (§13.2) gives the reason `hot-path:<lane>`; the entry lives as long as the lane, and Devkit's `kcode complexity` fails it once `devkit.php` no longer declares the lane (E-093).
- **Forms.** In a hot path, code prefers the forms below. Each costs what the table shows against the form it replaces, measured on PHP 8.4 in time, with OPcache and under the JIT:

| In a hot path, write | Instead of | Cost of the form replaced | Evidence |
| --- | --- | --- | --- |
| `foreach` | `array_find()`, `array_any()`, `array_filter()`, `array_map()` | 2.3–8.7× / 4.1–20.8×; 35 to 50 ns per element (§30) | B19 |
| a query method | a get hook (§30) | 1.0× / 6.5× | B20 |
| `$a >= $b ? $a : $b` | `max($a, $b)`, `min($a, $b)` | 1.7× / 2.4× | B18 |
| the state restored on each exit | `finally` | 1.1× in instructions, not significant in time / 1.3× | B18 |
| guard clauses, a constant set or table (§25) | a method or a closure in a condition; its parts computed before it | 1.3–2.3× / 1.3–2.1×; up to 3.0× | B25 |

- **Not types, not safety.** A hot path removes call boundaries and indirection, never a type (§1), a validation or a security control.

Outside a hot path, every rule stands: 10 ns is nothing for a method called a few times per request.

## 14. Method & Module Design — Martin × Ousterhout Synthesis  *(resolves E-018)*

- **Decompose for clarity, never to hit a line count.** Extract when a method earns a meaningful name or removes duplication — not because a body exceeds *N* lines (Ousterhout on "shallow methods" and "classitis"). In a hot path, an extract costs a call per item (§13.5).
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

### 16.0 Choosing a name  *(E-087)*

A name is chosen in three steps (Feitelson et al., 2022):

1. **The concepts** a reader needs at the place of use: the domain concept; its role, when two of the same kind meet (`$source`, `$target`); its unit, when it is a quantity (`$timeoutSeconds`).
2. **One word per concept.** A concept keeps one word across the component, so that one concept has one name and one name one concept (Deissenboeck and Pizka, 2006), written in full except the abbreviations of §31. A component with a domain vocabulary keeps it in `docs/glossary.md`: each concept's word and the role words that may qualify it.
3. **The grammar of its kind:**

| Kind | Grammar | Examples |
| --- | --- | --- |
| Class, value object | a noun phrase of the domain | `EmailAddress`, `JobEnvelope` |
| Service | scope + agent noun | `ProviderResolver`, `MiddlewareDispatcher` |
| Event | past participle | `CircuitOpened`, `TransactionCommitted` |
| Exception | problem + `Exception` | `ProviderUnavailableException` |
| Command method | verb + object (§16.2) | `confirmOrder()`, `dispatch()` |
| Query method | noun phrase; `withX()`, `toX()`, `parseX()` (§16.2) | `domain()`, `withStatus()` |
| Predicate method | a prefix of §16.1, or a verb in the third person | `isTerminal()`, `contains()`, `supports()` |
| Boolean property or parameter | an adjective or past participle, or a prefix of §16.1 | `$nullable`, `$required`, `$deprecated` |
| Quantity | noun + unit, or `max`, `min` or `total` + noun | `$leaseSeconds`, `$maxAttempts` |
| Test method | the behaviour: subject, outcome, condition (§19.8) | `checksEachPinnedArtifactInOrder()` |

A name contradicts its declaration when it asks a question and does not return a boolean, reads as a setter and returns a value, or reads as a boolean and holds something else: §18 lists the three (E-089).

### 16.1 Boolean prefixes

| Prefix | Semantics | Example |
| --- | --- | --- |
| `is` | current state/identity | `isActive()`, `isTerminal()` |
| `has` | possession | `hasPermission()` |
| `can` | capability | `canRetry()` |
| `should` | conditional decision | `shouldRetain()` |
| `was` | past state | `wasAcknowledged()` |
| `needs` | requirement | `needsAuthentication()` |

Two forms without a prefix read as predicates too (E-087):

| Form | For | Example |
| --- | --- | --- |
| a verb in the third person | predicate methods | `contains()`, `supports()`, `matches()` |
| an adjective or a past participle | boolean properties and parameters | `$nullable`, `$required`, `$deprecated` |

A bare verb is not a predicate: `$track` reads as a command, `$tracked` as a state. A method that acts and returns a success flag (`remove(): bool`) breaks command–query separation (§16.2), unless an implemented interface imposes it, as PSR-16 imposes `delete(): bool`. In the ecosystem, 44.9% of the boolean methods and 17.2% of the boolean properties start with a prefix of the first table; a fifth of the methods ask with a verb in the third person, and 37.8% of the properties are adjectives or past participles (proof checklist E31).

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
> **Settled (E-088).** `kariricode/contract` follows the rule too. On 2026-12-17, 90 of its 92 interfaces carry no suffix, and none of the 351 interfaces of the components does (proof checklist E31). `ExceptionInterface` is the sanctioned root contract; `LoggerExtendedInterface` is retired in Contract 3.0 under the closed transition of §32.3 (E-102), rather than renamed. The naming check fails any other suffixed interface.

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

**Required documents.** A `README.md` in the layout of KaririCode Devkit's README standard, with these sections: *Overview* and *Features* for implemented libraries, *Usage* (the first example a reader can paste and run), *Limits* (§17.4), *Conformance* (the Spec version and the ARFA and ASVS levels declared per §4, with links to the ASVS map in `SECURITY.md` and to the quality record), *Compatibility* (§32.3) and *Security* (§24.5); `SECURITY.md` (§24.5); `LICENSE`; the quality record of the release (§29.4).

**Capability-first READMEs (E-101).** The README is the entrance to the four kinds of document, not one of them: from it a developer decides, before installing anything, whether the library solves the problem at hand. A library is *implemented* when its repository holds the code of a Composer package of any `type` but `project`, released or not, a command-line tool such as Devkit included; an application that is deployed, a website, an image or a study is not one, and *Overview* and *Features* are optional in its README. For an implemented library:

- **Introduction.** Before its first section the README has only the title, the badges, the tagline, the introduction and the link to a translation. The introduction is one or two short paragraphs: the problem, the library's scope, what a developer can build with it, and whether it needs a framework or a running service; one more line may say that the library is unreleased, experimental or discontinued. Release notes, gate results, evidence digests, review status and lists of types are not part of it.
- *Overview* explains the approach and the principal capabilities in terms of developer needs, maps them to representative use cases, and states the boundaries: what the library integrates with and what stays the application's work. *Features* covers each functional family that the package offers through its public types (those that are not `@internal`, §32.3) or its commands, and each supported integration, with the distinctions that change a choice. A functional family is the set of public types or commands that serve one need; a public type or command that fits no family in *Features* shows that one is missing. Each use case is tied to the capability that serves it, and each family has a link, there or in *Documentation*, to the guide, the example or the reference that shows it. A small focused library may do this in a few lines; a broad library should use grouped bullets or a capability matrix.
- *Usage* delivers a complete first working result with the actual public API and prerequisites (§17.3). Representative additional scenarios may follow; one that needs a running service opens with `// illustrative` and names the service as the reason (§17.3), and is not evidence that the call works; link to guides and the reference for exhaustive details.
- Describe only capabilities that the documented revision implements, and mark the experimental ones (`@experimental`, §32.3). Planned work is named as planned, in *Status* or *Limits*, with a link to what tracks it. Gate results and release admission belong to *Conformance* and the quality record (§29.4), not to the introduction, *Status*, *Overview* or *Features*. Comparative or quantitative claims require §17.4 evidence.
- Keep the established layout, in which *Overview* and *Features* come before *Installation*, with one H1, scannable headings and the limits and conformance sections. Neither a list of types or methods, nor long paragraphs where grouped bullets or a table would let a reader scan, nor an installation-only README is adequate. No minimum line count, number of features or arbitrary target length applies: a capability may be one line with a link, but it is not left out to save space. Where relevant, a diagram or table should make a relationship or choice clearer than prose.

A placeholder, a repository with no implementation, needs only the title, the tagline, *Status* and the license: *Status* says what the name is reserved for, which packages cover that ground today and, when a design exists, what is planned, as planned. The other required documents start with its first code. An unreleased library, one with no release tag (§32.2), says so in *Status*, in one short paragraph (what works today, what is experimental and what is planned), and may leave *Usage* out until its API settles; its quality record, and the link to it in *Conformance*, may wait for its first release (§29.4). Every example it does show follows §17.3. A reviewer decides, on one named revision, whether the introduction, the coverage of capabilities, the use cases, the boundaries and the evidence meet these rules, and the quality record keeps the decision (§29.4). KaririCode Devkit's README standard gives the layout and an example; the checks of §17.6 complement this review and do not replace it.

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

### 17.7 Admission of a non-PHP documentation portal  *(E-097)*

The publisher in §17.5 is subject to this standard even when its build is not a PHP component. Its owner may select the `documentation-portal` profile. It is an additive scope, not a substitute for a component profile. A repository with PHP components keeps their component checks; a portal profile does not remove them. The profile confers no ARFA or ASVS level. The security requirements applicable to the portal are determined and recorded under §4 and §24.

**Scope and authority.** The owner's versioned policy names the profile and repository, the project root relative to the repository, the package manifest and dependency lock, the source formats, the generated output, and the trusted toolchain and required controls. Resolve paths within the declared boundary, reject ambiguous or conflicting roots and symlink escapes, and refuse an unknown profile or unrecognized source format. The scanned tree alone cannot authorize a profile or relax a control (§24.3). Absence of `composer.json` never selects a profile. No fictitious package identity is introduced.

**Mandatory controls.** In addition to application-specific controls set by the owner, every portal admission has these control identities:

| Control | Required evidence |
| --- | --- |
| `scope` | Verified repository, profile, source and output inventory, policy and toolchain digests; the actual candidate revision. |
| `content` | Documentation quality and reference checks (§17.2, §17.4, §17.5), local links, anchors, navigation and all published capability/version claims traced to their pinned source revisions. Supported formats and examined paths are recorded. |
| `examples` | Executed examples and claimed commands under their actual pinned runtime or component context; fragments distinguish themselves with a visible reason. PHP examples retain §17.3; an artificial Composer project is not evidence. |
| `dependencies` | Complete dependency resolution from the committed lock without silently executing dependency code (§32.1), version-pinned tools, dependency vulnerability audit and a CycloneDX SBOM of the dependency scopes (§32.2). |
| `security` | Threat model, applicable ASVS controls, owner policy and independent evidence, including secret scanning over the declared repository scope and applicable source, configuration, dependency and fail-closed checks (§24). Scan coverage and exclusions are recorded. |
| `build` | Successful real build from verified inputs, not fixture data; independent repeat from the same pinned inputs with identical published file inventory and byte digests. |
| `browser` | Rendered output checked in a real browser: applicable WCAG 2.2 AA checks (§27), keyboard access, navigation and representative functional routes, with a reviewed inventory, actual tool results and documented limits. Static checks alone are insufficient. |
| `publication` | Candidate-bound record (§29.4), exact artifact inventory and digests, release provenance verified under §32.2, and a promotion mechanism bound to the admitted artifact digest; after publication, verification that the admitted bytes are the bytes published. |

**Applicability.** Record each PHP-specific requirement that has no subject in this portal scope, with the reason and owner-approved applicability decision. Such a result is `not-applicable`, not a passing check. Every control in the table still requires evidence; a format that the portal actually publishes, PHP example that it claims, or security surface it exposes cannot be omitted. Manual content and security review remain required where automation cannot decide them. The portal must not report component conformance merely because its own profile passes.

**Decision.** Each mandatory control must have exactly one current, independently verifiable record for its expected source and artifact subject. Verify the records, expected control set, policy identity, tool identity, source and artifact digests and terminal outcomes, and recompute the verdict (§24.1, §24.4). Missing, duplicate, stale, malformed, contradictory, failed or unverified evidence never admits publication. The candidate policy cannot replace the owner's independently supplied policy. Before promotion, verify all pre-publication evidence including the expected artifact digest and the controlled promotion mechanism. After promotion, independently verify the published inventory and digests before declaring release admission complete. A difference or absent post-publication evidence blocks completion; a later rebuild cannot substitute for the admitted artifact. The presence of a passing fixture, a passing build or documentation-only CI does not admit the real publication. The profile is implemented by the reference engineering toolchain; until its applicable controls can be verified, the portal remains unadmitted.

## 18. Prohibited Antipatterns

Zero tolerance; validated by conformance tests (§29.2).

| Antipattern | Why | Correct alternative |
| --- | --- | --- |
| `toArray()` / `fromArray()` | breaks encapsulation, loses types | public readonly properties |
| `jsonSerialize()` | same as `toArray()` (E-001) | `SerializableData` + `json_encode()` |
| Zero-argument `getX()` accessors and `setX()` mutators over stored state | ceremony without value; setters reopen mutation; a getter costs 2.4 to 4.8 times reading the property (E-082) | `public readonly`, `private(set)`, or an interface property `{ get; }`; derived values are named queries (`domain()`, `isGranted()`) |
| Property hook on a `readonly` property or inside a `readonly class` | compile error on PHP 8.4 and 8.5 (§11) | a query method, or the alternative VO form (§5.2) |
| `…Interface` suffix on capability interfaces | interfaces *are* contracts | `Cache`, not `CacheInterface` — **except** sanctioned base/root contracts (§16.3 carve-out, e.g. `ExceptionInterface`) |
| `Manager`/`Helper`/`Util` | vague names hide SRP violations | specific noun: `CachePool` |
| A method named as a question (`isX()`, `hasX()`, `canX()`, `shouldX()`, `wasX()`, `needsX()`) that does not return `bool`; a `getX()` or a conversion (`toX()`, `asX()`) that returns `void` | the name promises a result the declaration does not give (E-089) | return what the name promises, or name it for what it does (§16.0) |
| A `setX()` that returns a value other than `void`, `self`, `static` or its own class | the name says it stores, the declaration that it answers (E-089) | a command that returns `void`, or a query named for its result (§16.2) |
| A property named as a boolean (`$isX`, `$hasX`, …) whose type is not `bool` | the name promises a yes or a no (E-089) | a name for what it holds |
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

**Imposed names (E-089).** A name that an implemented vendor interface, a protocol's command or an external specification imposes, such as PSR-16's `setMultiple(): bool` or the `shouldSample()` of OpenTelemetry's sampler, is exempt from the three rows on names that contradict their declarations, with its reason recorded beside it.

## 19. Testing Standard  *(NEW, resolves E-028)*

Quality is verified, not asserted (E-006). Testing is itself specified.

### 19.1 Test layers (the `tests/` tree)

- **Unit** — one class in isolation; doubles only at architectural seams (interfaces). Pure value objects/entities use no doubles.
- **Integration** — a component against real adapters (real DB in a container, real filesystem); verifies wiring, SQL, serialization.
- **Conformance** — automated enforcement of this specification (§29.2): antipatterns, naming, complexity, fail-closed, connascence, mutable-static prohibition.

### 19.2 Doubles policy

Prefer real objects. Use a double only to cross an I/O or non-deterministic boundary (clock, network, DB, randomness). Mock **interfaces, never concrete classes**; no partial mocks of the class under test. `Clock` and `RandomBytes` abstractions in `Contract` make time and randomness injectable, hence testable (these abstractions are listed in §31).

**No copy of a published type.** A test never declares an interface or a class that another KaririCode component publishes. It requires the component as a development dependency (§19.6) and uses the real type: a copy keeps passing after the original changes, and hides that the two no longer fit (E-096).

### 19.3 Property-based testing (pairs with §6)

Where a value object claims an invariant ("a `Percentage` is always 0–100"), assert it with property-based tests over generated inputs, not only examples. This directly validates *make illegal states unrepresentable*.

### 19.4 Mutation testing

Coverage measures lines executed, not assertions that matter. A mutation-testing gate (Infection, run as `kcode run infection`) guards against vacuous tests. **MSI ≥ 80% and covered-code MSI ≥ 80%** (mutation score indicator; Infection's `minMsi` and `minCoveredMsi`) on core domain code. Never narrow the mutated source, drop mutators or lower a threshold to raise the score: an escaped mutant is killed by a new test, or recorded as equivalent with its reason.

**Contract 3.0 declaration-only applicability (E-102).** This case is
limited to `kariricode/contract` 3.0.0, whose approved retirement removes
its last concrete implementation. An empty Infection campaign is not a
pass. The candidate must demonstrate, through an independently verified
complete inventory of the exact committed production and autoload scope,
that every PHP file parses as interface declarations with no executable
body, embedded implementation, executable top-level statement or
autoloaded executable file. Bind the proof to the candidate tree, source
paths and content digests, the trusted admitted DevKit and the exact
configuration. Retain the actual analyzer and coverage output and the
Infection result; no score is computed for an empty denominator. The
quality record identifies mutation as **not applicable** only after the
proof succeeds (§29.1). An executable body, missing file, unknown syntax,
incomplete scope, stale identity or failing proof invalidates this
disposition and the normal gate applies. This does not change any
threshold, any scanner, or the scope of any other package or release.


### 19.5 Coverage

Line/branch coverage is a **floor** (≥ 90% domain, ≥ 80% overall), never the goal; MSI and conformance carry the real weight. The floor is checked by the coverage row of §29.1 and reported in the quality record (§29.4).

### 19.6 Dev/test dependencies are exempt from the zero-dependency rule

The zero-dependency mandate (§20.4, §31) governs **runtime** code only. The QA toolchain (PHPUnit, PHPStan, Psalm, PHP-CS-Fixer, Infection, a property-testing library) is permitted and expected, and never ships in the runtime classmap. It is provisioned **outside** the component (E-050): KaririCode Devkit installs it into `.kcode/` from `devkit.php`, which pins each tool's exact version, and from the committed `devkit.lock` (`kcode init --lock`), which pins the resolved graph of their dependencies. The component's own graph stays small, and the toolchain lock is audited like the runtime lock (§24.2). `require-dev` holds only libraries the suites themselves use, such as a PSR-7 implementation or a reference implementation for differential tests.

### 19.7 Adoption phasing

New and modified code must meet §19.3–19.5 immediately. Legacy components get a defined grace window to reach the MSI target, tracked per component; the conformance and fail-closed suites (§29.2, §24) are **not** subject to grace and apply at once.

### 19.8 Test names  *(E-091)*

A test method carries PHPUnit's `#[Test]` attribute and is named, in lower camel case without the `test` prefix, by the behaviour it checks: its subject, its outcome and, when it matters, its condition (`checksEachPinnedArtifactInOrder()`, `rejectsAnExpiredTokenWithItsReason()`). One style holds across the ecosystem, the one 30 of its 58 repositories already lead with (proof checklist E35); a test written with the prefix is renamed when its file is next changed. §29.2 checks the style.

---

---

*KaririCode Specification **V4.11.1** — ARFA 1.3. Module: Part III — Code Standardization. Part of the KaririCode Specification V4.11.1; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
