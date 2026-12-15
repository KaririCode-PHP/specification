# F-01 · Evidence register for candidate 0.1

Exploratory results. The adoption thresholds below are proposals for
independent replication. They were not preregistered for this local run.

## Claims and counterexamples

| ID | Falsifiable prediction | Observation and disposition |
| --- | --- | --- |
| H1 | All four expressions preserve outcomes | 99 accepted and 15 invalid inputs × four forms × sync and queued. All 912 comparisons passed for the selected fields. One divergent signature fails. |
| H2 | Building branches preserves the prefix and policies | Targeted phase and retention checks passed. Adaptation tested only on the untyped path. A changed sibling blocks use. |
| H3 | Stage declarations alone prevent incompatible chains | Refuted. A mismatch reaches execution. Failure barriers tested separately. Exclude this shortcut from the typed profile. |
| H4 | Domain output survives adapter substitution | Four HTTP and argv pairs agreed with eight observations. Partial. Any missing observation or different rejection fails. |
| H5 | Analysis rejects illegal continuations and incompatible steps | Six phase or argument errors and two edge errors detected at expected locations. Native enforcement alone refuted. Analyzer coverage limited to files in static.py. |
| H6 | Readonly construction ensures safe reuse | Refuted by mutable capture. Pure fixture passed 10,000 sequential checks and builder release. Concurrent isolation remains open. |
| H7 | Typed construction removes at least 40% of expression tokens | Passed once. Explicit 48, staged 42, factory 44, typed 27. Reduction 43.75%. Whole-feature savings open. |
| H8 | Rebuilding costs within 2% of explicit build plus run | Refuted here. Prebuilt execution merits replication. |
| H9 | Humans finish faster without quality loss | Open. Apply the [study](study.md) independently. |
| H10 | Agents finish faster without quality loss | Open. Same screen, separate data. |
| H11 | Components stay independently usable | Open. Two edges share one implementation. Require separate clean installs, dependency and removal tests below. |
| H12 | Service performance stays within budget | Open. Require load tests below. A CLI batch mean cannot establish tail latency. |

[verify.php](lab/verify.php) compares against explicit construction and a
separate cents formula, including the discount boundary, stage order,
history, metadata and SHA-256. Cases share code and are correlated.
The queued path uses framework test support. It exercises scheduling,
not concurrent I/O. Observation count alone cannot prove privacy.

## Fixture revision

The recorded timing samples predate the switch to KaririCode attribute
engines. Keep them as historical evidence. Reproduce the old workload
from specification commit fd72bef. Repeat timings for the current fixture
before making new performance claims.

## Reproduction

From this repository root with PHP CLI, Composer 2, Python 3.12 and Git,
use a clean temporary checkout. The framework lock SHA-256 must be
`104203c3f7c5771e3fb3a5ef7ecdcbd987ba02c99b555b65302442063aa2f2ab`.

```bash
export FRAMEWORK="$(mktemp -d)"
git clone https://github.com/KaririCode-PHP/framework.git "$FRAMEWORK"
git -C "$FRAMEWORK" checkout --detach cbdbd305488b15323448ec41e9f43e128574f534
sha256sum "$FRAMEWORK/composer.lock"
composer -d "$FRAMEWORK" install --no-plugins --no-scripts --no-interaction
export EXAMPLES="$(mktemp -d)"
git clone https://github.com/KaririCode-PHP/examples.git "$EXAMPLES"
git -C "$EXAMPLES" checkout --detach eb1e0f05051ca9375f339292c4c7f6ea029328f3
composer -d "$EXAMPLES/framework-orders" install --no-plugins --no-scripts --no-interaction
cd proposals/fluency/lab
php ../attributes-test.php
php ../operation/input-test.php
composer -d qa install --no-plugins --no-scripts --no-interaction
php verify.php
python3 static.py qa/vendor/bin/phpstan
php tokens.php
python3 summary.py
python3 study.py --self-test
php -d opcache.enable_cli=1 -d opcache.jit=off measure.php > /tmp/repeat.csv
python3 summary.py /tmp/repeat.csv
```

Contracts.php contains deliberate errors. Analyze it without executing it.
PHPStan 2.3.7 at maximum level must report exactly the marked diagnostics.
The measured expression excludes wrapper, imports, shared preparation,
functions and implementation. Counts use significant PHP lexical tokens.
For adoption repeat H7 across eight complete tasks including setup and
error handling. Require median reduction ≥40% and publish every result
including increases. Measure model tokens independently.

## Timing

Linux AMD EPYC 9V74, PHP 8.4.27 CLI, OPcache enabled, JIT off.
[Raw batch means](lab/samples.csv) in ns per operation. One process,
2,000 warmups per case and variant, 32 balanced blocks, 20,000 builds
or 3,000 calls per batch. Inputs repeat one rejection and four successes.
Build includes stage assembly with prepared functions. Execute reuses Flow.

| Case | Explicit median ns | Typed median ns | Median paired change | Descriptive 95% interval |
| --- | --- | --- | --- | --- |
| Build | 1728.4 | 2940.7 | +70.39% | +68.63 to +72.86% |
| Execute | 7101.1 | 7074.6 | +0.22% | −0.35 to +0.80% |
| Rebuild and execute | 9012.1 | 10281.4 | +13.53% | +12.07 to +14.81% |

Compute ratios within blocks before taking the median. Percentiles use
10,000 bootstrap resamples of blocks, seed 13046. Serial correlation,
shared CPU and process state limit inference. CI replays the analysis.
It cannot certify speed. No memory or allocation conclusion follows.

## External qualification

For H11 test preparation, sanitizer, validator, transformer, state pipeline,
router, HTTP and framework integration separately. Record versions and
public API diffs. Exercise a valid input, a rejection, an invalid declaration
and a change of implementation in each applicable task. Remove the candidate
and run the explicit consumer unchanged. Reject new transport imports,
required shared runtime packages or changed named arguments.

For H12 freeze hardware, versions, payload mix, retention, telemetry,
concurrency and offered load before collection. Run cold and warm workers,
success, rejection and failure paths at low load and near saturation.
Use open-loop arrivals and include timeouts. Randomize paired deployments,
at least 30 independent pairs per cell and 100,000 requests per arm per
pair after warmup. Publish all latencies, errors, RSS and throughput.
Bootstrap paired deployments with simultaneous one-sided 95% bounds
(Bonferroni over all cells and endpoints). Require upper loss ≤2% for
successful throughput and upper increase ≤3% for both p95 and p99.
Any extra incorrect result, timeout increase or inconclusive bound blocks
promotion. Repeat independently. For market comparisons additionally pin
competitor releases, match semantics, verify configuration with independent
reviewers and disclose unsupported cases. No ranking follows from F-01.
