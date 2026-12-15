# FL-01 and FL-02 · Start with the value a reader can see

Experimental design 0.1. [ADR-011](../../../adr/ADR-011-result-led-composition.md).
No released API, new standard, package dependency for applications or claim
of novelty. The question is whether a person can start at a surprising
total, find its cause and change the correct rule without reading the
whole application. The same evidence should be available to an editor
and an agent.

## FL-01 · Read backward, write forward

A customer expected free shipping. Why did the total change from 10000
to 10750 cents? Start from the [property on the quote](Values/Quote.php).
The lab reads a get-only PHP 8.4 hook and then follows the types of the
functions that produce its inputs. The discovery direction is the reverse
of the execution direction.

```text
Quote::$totalCents = subtotal.cents + shipping.cents  Values/Quote.php#L15
Quote <- Subtotal, Shipping  Checkout/quote.php#L7
Shipping <- Subtotal, Zone  Delivery/shipping.php#L7
  reads Subtotal::$cents, Zone::$feeCents
Subtotal <- Basket  Pricing/subtotal.php#L7
  reads Basket::$unitCents, Basket::$quantity
Supplied by the caller: Basket, Zone
```

This is a static view of possible dependencies. The shipping function may
read the zone on only one branch. Only a controlled execution can show
a price difference. The JSON view records source, line, function, direct
property reads and source hashes. No customer data or captured values
belong there. Report unresolved behavior explicitly. Do not interpret
a source hash change as an observed business change.

### What the author writes

[Delivery/shipping.php](Delivery/shipping.php) is an ordinary PHP function.
The threshold is visible at the decision. A zone is required by the local
rule. A trusted carrier can instead supply an already computed Shipping
value to a different deployment profile. The caller selects the profile
at composition time. Client data cannot select a cheaper route.

[Quote](Values/Quote.php) has immutable backing properties and a virtual
sum per specification §11. Keep decisions in functions. Keep calculation
of this trivial derived view in the property. Calls to a carrier, policy
checks, writes, logging and authorization do not belong in a hook.

### A change must produce an example

[experiment.py](experiment.py) changes one number in a temporary copy
of the shipping rule. The threshold rises from 10000 to 12000 cents.
Run both versions for one unit at every integer price from 1 to 15000,
local fee 750, supplied fee 350. Check each result against an independent
formula. Also check that eight units at 1250 give subtotal 10000.

| Profile | Required values | Changed outcomes in 15000 pairs |
| --- | --- | --- |
| Local quote | Basket, Zone | 2000, exactly 10000 through 11999 |
| Supplied shipping | Basket, Shipping | 0 |
| Subtotal only | Basket | 0 |

The first distinguishing input in this ordered domain is 10000. The old
output is (10000, 0, 10000) and the new output is (10000, 750, 10750).
A whitespace-only control changes a source hash with zero output differences.
A bounded sample cannot establish equivalence for arbitrary inputs. No
carrier is called. All numbers are trusted, positive, bounded lab data.

## FL-02 · Grow a module by extracting a rule

Start with the explicit PHP call when one file suffices. Here is the
handwritten control for the local profile, with the same business functions.

```php
$subtotal = subtotal($basket);
$shipping = shipping($subtotal, $zone);
return quote($subtotal, $shipping);
```

When rules acquire different owners or lifetimes, extract the smallest
independent decision. Keep each export near its examples. No empty directory,
provider class or interface is required just to make a module exist.

| Owner | Public contribution | What can disappear |
| --- | --- | --- |
| Pricing | Basket to Subtotal | Delivery and Checkout when pricing alone is deployed |
| Delivery | Subtotal and Zone to Shipping | Entire directory for the carrier profile |
| Checkout | Subtotal and Shipping to Quote | All knowledge of how shipping is obtained |
| Application | Trusted inputs, available exports, desired result | Parser, build tools and unused files in the runtime bundle |

In this prototype the root lists allowed files, inputs and one goal in
[build.php](build.php). Directory names do not determine priority. A
function's output type defines its contribution. Namespaces, ownership,
private helpers and package visibility need a separate production design.
The shared Shop namespace and reviewed value list keep this experiment small.

### Resolution law

Given a goal G, trusted inputs I and selected pure functions P, work
backward from G. Resolve each dependency from exactly one supplied value
or one producer. Reject duplicate producers, ambiguity with a supplied
value, cycles, unknown values, unused external inputs and missing providers.
A missing provider reports its dependency path. Never implicitly turn
a missing value into public request input. Each reachable function appears
once in topological order. Emit a typed PHP closure. Only the trusted
composition root may add an external value.

The same law gives three tests of modularity.

1. Remove Delivery. A local build must identify Missing Quote → Shipping.
2. Supply Shipping explicitly instead. The carrier plan has no Zone, local
   fee policy or Delivery file. Its bundle runs with the module absent.
3. Replace the local policy with one needing only Subtotal. The old Zone
   input now fails as unused. A smaller boundary compiles. This checks
   declared parameters, not data collection elsewhere in the application.

### Boundaries and costs

The [compiler](compile.php) uses KaririCode Parser with the PHP 8.4 grammar
and no binding or type checking. It accepts a narrow fixture shape. One
Shop function per file with named value types and one constructor return.
Direct reads, selected binary expressions and ternaries are supported.
It rejects a time() call. It cannot certify general purity, constructor
safety, deep immutability, dynamic PHP, field existence or type correctness.
Reviewed value files and application manifests are trusted. This is not
a sandbox. PHP compilation, static analysis and test execution remain
required. The Quote projection reader recognizes one direct sum.

Generated code references source files. Rebuild and deploy those files
together. The test copies only reachable business files and values into
a fresh directory and executes with php -n without Composer, a container,
the parser or the Framework. The probe itself supplies test values.
Build tooling adds complexity. For a single straight path the handwritten
control may be easier. No throughput advantage is established.

Use the calculation inside an explicit ARFA stage after preparation and
before the [F-02 effect boundary](../operation/README.md). The lab covers
only the pure calculation. Never infer order for effects from matching
types. Exclude authority, persistence, deadlines, retries and tenant
selection from this resolution mechanism.

### Reproduction

Use PHP 8.4 or 8.5, Composer 2 and Python 3.12. Set PARSER to a checkout of
KaririCode-PHP/parser at 3e6499e7301496093de1ed0253b14c395e34f0d4.
Run from this directory.

```sh
composer -d "$PARSER" install --no-dev --no-plugins --no-scripts --no-interaction
php build.php local why
php build.php carrier json
php build.php pricing
python3 experiment.py
```

The default output is PHP for inspection. The harness builds the isolated
runtime. [negative.php](negative.php) covers nine rejected declarations.
The test matrix exercises both PHP versions.

### What would change the decision

Compare the handwritten version, an explicit typed builder and this
experiment with equal tasks and complete setup counted. Ask independent
people and agents to trace a wrong total, change eligibility and replace
delivery. Collect time, wrong files edited, unexpected affected profiles,
invented APIs and amount of context read. Include a case where the correct
response is to refuse an unsafe substitution. Preserve direct PHP if
extra navigation outweighs the explanation, removal and change evidence.
No human or agent usability conclusion follows from the compiler tests.
