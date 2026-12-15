# FL-06 · Compile one operation offline

Experimental decision for EstimateOrder only. Keep the FL-04 PHP declarations
as the authoring surface. Generate an inspectable factory that calls the same
Preparation, Stage and StatePipeline with full retention. A worker can reuse
the loaded factory and bind a trusted Tariff per scope. Input never selects
a binding. No discovery or signature inspection runs on the compiled path.

The compiler MUST rediscover the FL-05 map, compare it to the reviewed
snapshot and check constructor order separately because sorted JSON loses
that information. Only the three known integer ranges are emitted. Reject
unsupported policy or order changes. Lint before writing changed files.
Deploy a complete immutable staging tree together. The loader MUST reject
stale inputs before including generated PHP. Hashes assume a trusted manifest
and a lock-matched installation. They provide no authentication.

## Reproduce

Use the [FL-05 environment](../semantic/README.md) and the examples,
parser and class-discovery revisions pinned in the Fluency workflow.
From this directory run

```sh
python3 -B build.py
python3 -B test.py
git diff --exit-code -- factory.php manifest.json
php verify.php
python3 bench.py
# Replace local samples only when collecting new evidence
python3 bench.py --measure
```

The build test checks unchanged output timestamps, reordered fields and
individual file mutations in isolation. The differential test compares
ordered errors, result value, metadata, state version, hash, history length
and stage names against cached FL-04 over 2,608 inputs. It checks history
integrity and tariff isolation separately. Timings are excluded from parity.

## Local evidence

PHP 8.4.27 CLI on Linux, OPcache enabled, JIT off. Each of 12 rounds rotates
the order of four fresh processes. Medians below summarize samples.csv.
Startup includes loading and first binding after PHP starts. Bind averages
500 factory calls. After 500 warmups each process times 5,000 runs with
four successes per rejection. Percentiles use nearest ranks within a process.
RSS covers the whole process. All times in nanoseconds.

| Path | Startup | Bind | Mean run | p95 | p99 | Peak KiB |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Compiled | 3101154 | 1804 | 3929 | 4597 | 5454 | 22822 |
| Cached | 3415268 | 9139 | 4310 | 4862 | 7842 | 22752 |
| Interpreted | 3407752 | 9128 | 8141 | 8653 | 21982 | 22796 |
| Direct | 3416626 | 9209 | 4101 | 4727 | 7231 | 22784 |

Seven unchanged builds including Python startup took 103, 95.3, 82.3,
82.2, 81.5, 87.7 and 82.2 ms. Discovery still runs in full. FL-04 direct
uses handwritten checks but still describes the operation at bind time.

Keep promotion blocked pending namespaced multi-domain coverage, independent
replication and ADR-012 competitive workloads. This fixture measures no
transport, persistence or concurrent traffic. CI gates correctness only.
