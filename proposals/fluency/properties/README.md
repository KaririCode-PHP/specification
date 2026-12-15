# FL-03 · Properties, types and semantic contracts

Experimental 0.1 under [ADR-012](../../../adr/ADR-012-arfa-developer-experience.md).
No changes to published validators, Framework or ARFA conformance.

## Start with the operation

[QuoteOrder.php](QuoteOrder.php) is the entire domain. It can be loaded
without Composer. The application receives one prepared QuoteInput.
The operation exposes one named method. Quantity owns the limits and
defends its invariant on direct construction. The readonly DPO only
transports the value. Quote has readonly stored properties and a get-only
virtual total in integer cents per specification §11. No hook performs
I/O, authorization, validation or lazy loading.

[lab.php](lab.php) puts the KaririCode Validate attribute on the decoded
Fields object at the edge. Both bounds reference Quantity constants.
The attribute describes rejection before the domain runs. It grants no
authority. A client cannot submit the price, computed total or tenant.
The fixed price of 1250 keeps this test independent of persistence.

## ARFA contract

1. Accept only an already decoded array with exactly one integer quantity.
   Reject null, strings, booleans, floats, missing or extra fields without
   casting. Duplicate JSON keys require separate wire validation.
2. Reject out-of-range integers with a stable field code. Shape and range
   failures must yield no pipeline run. Transform only accepted input to
   Quantity and construct QuoteInput.
3. Run the named quote stage through Flow and StatePipeline. Preserve full
   history and the state digest. Check total, version 2 and one transition.
   This is a pure synchronous Core fixture. Adaptation and writes are absent.
4. Compare every candidate to an independent expected range and cents
   formula. A missed rejection or changed result blocks the candidate.

## Decision for the next prototype

Keep the small domain class and explicit preparation. For a known integer
range, resolve the attribute once when binding the application. Capture
only scalar bounds. The bound closure rejects unsupported rule shapes at
setup. It is experimental and narrower than Validator. Do not silently
ignore groups, other rules, custom messages or processors. Keep the full
inspector path for general contracts. Require equivalent error details,
additional rules and a second operation before proposing a library API.

## Evidence

Each profile passed 100 accepted and 18 rejected inputs including integer
extremes. The harness also exercises direct construction and invalid rule
declarations. The example uses the pinned framework-orders dependency set.
Only the validation implementation varies. PHP means a handwritten guard
inside the same ARFA flow. Laravel and Symfony are component comparisons.

| Profile | Median µs per flow | Median paired change vs PHP |
| --- | --- | --- |
| PHP integer comparisons | 4.31 | 0% |
| Bound KaririCode attribute | 4.33 | +0.02% |
| KaririCode AttributeValidator and Property Inspector | 9.55 | +120.46% |
| Laravel 12.77.0 validation factory | 37.04 | +734.20% |
| Symfony Validator 7.4.26 Range | 7.55 | +74.53% |

[Raw samples](samples.csv) use PHP 8.4.27 CLI, OPcache enabled, JIT off.
Twenty rotating and reversed blocks, fresh process per profile, 1000
warmups and 1000 measured operations per block. Four accepted for each
range rejection. The timer includes flow execution and result checks.
Setup, attribute binding, HTTP and process startup are excluded. Each
profile uses its own normal validation API. The Laravel factory creates
a validator per payload. Only the pass flag is consumed. Rich validation
results have different costs. Percentages use within-block ratios before
taking the median. No equivalence, throughput or tail claim follows.
The [competitive protocol](../experience/README.md) remains open.

## Reproduce

Set EXAMPLES to KaririCode-PHP/examples at
9fb03265a75c7a73cf6811682a6359e2c9108646. Use PHP 8.4 or 8.5 with
mbstring and pdo_pgsql. No database connection is needed.

```sh
for dir in "$EXAMPLES/framework-orders" "$EXAMPLES/comparison" peer; do
  composer -d "$dir" install --no-plugins --no-scripts --no-interaction
done
python3 compare.py
```

The default verifies behavior and summarizes committed samples.
Run python3 compare.py --measure in a scratch copy to replace samples.
