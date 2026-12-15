# FL-04 · Preparing an operation from its signature

Experimental companion to [FL-03](../properties/README.md) and
[ADR-012](../../../adr/ADR-012-arfa-developer-experience.md). No runtime API change.

## Decision

Start with an explicit object and one named method. In [Order.php](Order.php)
EstimateOrder receives a trusted Tariff by constructor and a Line by handle.
Only Line fields are accepted from the caller. Tariff is supplied by the
application. Never infer privileged dependencies from input or share a
bound operation across incompatible scopes.

[Composition](plans.php) checks a public instance handle(Line) returning
Estimate. Reject nullable, optional, by-reference and unsupported signatures.
This narrow prototype recognizes one DPO and one integer range per promoted
property. It does not infer arbitrary services or compile general PHP.
The trusted declaration supplies field names, rule order and bounds. The
handwritten control duplicates the bounds to detect drift against the test oracle.

1. Reject missing, additional or non-integer fields before range checks.
2. Report all range errors in constructor order regardless of payload order.
3. Preserve the identity transform. Construct the readonly DPO by named
   arguments only after validation. Direct construction alone does not
   enforce the attribute.
4. Execute the bound method as a named ARFA stage with full retention.
   Check metadata, one transition, state version 2 and SHA-256 integrity.

The interpreted arm rereads reflection metadata on each valid shape.
Cached iterates prepared bounds. Bound captures scalar limits per field.
Generated checks the checked-in PHP against fresh emission at binding and
loads it only on a byte match. Deploy immutable sources together. No eval
or user-selected code path. All arms pay the same initial signature checks.
Only validation varies. Discovery, I/O, effects and asynchronous execution
are outside this experiment.

## Evidence

[Checks](test.php) cover 2600 combinations and eight malformed inputs
per arm, three invalid signatures and two tariffs in separate flows.
The [peer controls](peers.php) normalize native failures to the same
public field errors. Rich messages are excluded from the comparison.

| Validation | Bind µs | Prebuilt run µs | Rebuild and run µs |
| --- | --- | --- | --- |
| Direct PHP | 9.14 | 4.28 | 14.08 |
| Interpreted | 9.35 | 8.71 | 18.20 |
| Cached metadata | 9.52 | 4.50 | 14.74 |
| Bound closures | 10.11 | 4.39 | 14.89 |
| Generated PHP | 15.62 | 4.30 | 21.15 |
| Laravel 12.77.0 factory | 11.05 | 91.05 | 110.76 |
| Symfony Validator 7.4.26 | 12.12 | 13.29 | 30.15 |

[Samples](samples.csv) are batch means in ns per operation. Table entries
are medians across 14 rotated and reversed blocks, one process per arm
per block, PHP CLI 8.4.27 with OPcache enabled and JIT off. Checks warm
the code before timing. Each process measures 250 bindings, 1000 prebuilt
runs and 250 rebuilds with execution. Every fifth execution rejects two
fields. Bind excludes process startup and includes artifact comparison
and loading for generated PHP. Each peer uses its own validation API inside
the same KaririCode Flow. These are component measurements only.

Prefer cached metadata as the initial general implementation candidate.
It keeps a single rule interpreter and avoids generated artifacts.
Retain bound closures for investigation. The small numerical advantage
of generated PHP over closures in warm runs does not establish a reliable
win. Never rebuild per request by default. Recheck with more rules,
multiple DPOs, cold starts and [competitive workloads](../experience/README.md)
before promotion. No throughput or tail guarantee follows from these means.

## Reproduce

Complete the FL-03 setup with EXAMPLES exported. From this directory run

```sh
python3 compare.py
php -r 'require "plans.php"; echo emitValidator(describe(new EstimateOrder(new Tariff(1250))));' > /tmp/fl04.php
cmp generated.php /tmp/fl04.php
```

The default checks all profiles and summarizes stored observations.
Run python3 compare.py --measure in a scratch checkout to replace samples.
