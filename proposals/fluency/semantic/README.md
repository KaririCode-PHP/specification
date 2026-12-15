# FL-05 · An inspectable ARFA operation

Experimental profile 1. Start at [EstimateOrder](../signatures/Orders/EstimateOrder.php).
The operation accepts Line, requires a trusted Tariff and returns Estimate.
The application owns the choice of pricing provider. A request may never
select that provider. The [map](map.json) is offline evidence for a review,
not a runtime container or a new public framework API.

## Evidence boundaries

| Section | Source | Meaning |
| --- | --- | --- |
| declared | [Application policy](policy.json) | Logical owners, exports, imports, binding intent, stage, retention, capabilities and effects |
| observed | [PHP probe](probe.php) | Source hashes, signatures, property reads, validation metadata and named checks |
| inferred | [Model](model.py) | Dependency edges and possible impact on operation and output type |
| unknown | Explicit limits | Transitive effects, authorization, production lifetime and performance |

FileScanner returned only Line from the original four-class fixture.
The FL-04 entry file now loads one class per file. Require exact agreement
between Class Discovery and the Parser for these files. The Parser targets
PHP 8.4 syntax without name binding. The static pass reads promoted
properties and direct variable-rooted accesses inside handle.

The trusted phase loads FL-04, compares Property Inspector range metadata
with FL-04 reflection, supplies a synthetic Tariff through Dependency
Injection and exercises the generated validator and ARFA Flow. The accepted
case must produce 7750 cents and intact history. Zero quantity must be
rejected. This checks one binding and one generated artifact. It cannot
authorize compiling arbitrary operations.

The graph checks declared import and export boundaries, unique ownership,
binding names, ordered property traversal and cycles. Orders and Pricing
are logical modules sharing a source directory. The model uses unqualified
class names in one global namespace, integer leaves and one operation.
It does not enforce PHP package visibility or inspect arbitrary calls.
A declaration of purity, stage name or retention is not proof. An unlisted
field has unknown impact. A file digest change prompts review even when
behavior is unchanged. The snapshot covers discovered classes, not the
complete build or dependency lock.

## Reproduce

Follow [FL-04](../signatures/README.md) for EXAMPLES and dependencies.
Use Python 3.12 and PHP 8.4 or 8.5. Set PARSER to KaririCode-PHP/parser
at 3e6499e7301496093de1ed0253b14c395e34f0d4 and DISCOVERY to
KaririCode-PHP/class-discovery at 8391cc2b6d251c249015a39ce994d0cb9627e083.
The lab adds their source paths to the existing examples Composer loader.
Run only in a trusted checkout. The probe executes application PHP.

```sh
python3 -B model.py Line.quantity
python3 -B model.py Tariff.monthlyCents
python3 -B model.py > /tmp/current-map.json
diff -u map.json /tmp/current-map.json
python3 -B test.py
```

Compare the snapshot before accepting changes. Eight negative controls
mutate the in-memory inventory or policy. They cover module and type cycles,
private dependency, missing import or binding, duplicate ownership, missing
constraint and unresolved property. The previous FL-04 suite remains a
separate behavior check. No application request invokes this tooling.
Measure build cost, verify multiple namespaces and domains, and bind
evidence to all source and lock revisions before considering FL-06.
