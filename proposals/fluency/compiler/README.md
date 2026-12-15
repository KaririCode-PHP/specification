# FL-08 · Compiling module dependencies

Experimental decision for the [FL-07 quote](../modular/README.md).
Compile its constructor wiring offline. Preserve the existing ARFA plan,
including preparation, stage names, retention and revision selection.
The composition root supplies a trusted Catalog, revision and tax rate.

```php
$endpoint = Generated\Channels($catalog, revision: 1, basisPoints: 750);
$answer = $endpoint->cli(['2', '3', '1']);
```

The generated PHP calls ordinary constructors with named arguments.
No generated factory inspects types, reads the graph or resolves services
during a request. Activation still verifies the FL-06 manifest and takes
the price snapshot. Reuse the resulting endpoint within that scope.

## What the compiler knows

The offline probe executes trusted PHP. It reads named constructor
parameters, properties and unary handler signatures. Properties inform
module boundaries only. They MUST NOT become injection points. The closed
inventory includes the legacy global types. Tariff belongs to Pricing.
Adapters remain outside the graph behind Catalog. Exports, permitted
imports, scalar bindings and provider choices are explicit policy.

Resolve the three providers recursively by type. Reject missing bindings,
unknown types, private dependencies, forbidden imports, module or provider
cycles and incompatible stage signatures before emitting factories.
Graph diagnostics carry a stable code, a path and a suggested repair.

```json
{"code":"private","path":["Checkout\\Plan","Billing\\Quote"],"hint":"Depend on an exported contract"}
```

Checkout calls Orders inside its handwritten constructor. That edge is
declared explicitly. This experiment cannot enforce imports inside arbitrary
method bodies. It supports one provider per generated module. The Orders
compiler and Pricing snapshot remain separate inputs.

## Rebuild contract

Use the FL-06 environment with PDO SQLite and a trusted staging directory.

```sh
python3 -B build.py
python3 -B test.py
php verify.php
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php
```

Every build probes the inventory. A module key includes source hashes,
compiler files and dependency keys in topological order. Orders includes
the FL-06 manifest. Skip rendering and linting only on a key and output
digest match. Discard failed staging trees and publish complete immutable
sets. The graph assumes a trusted cache and a fixed PHP toolchain.

| Changed input | Factories regenerated |
| --- | --- |
| Channels | Channels |
| Checkout | Checkout, Channels |
| Billing, Pricing or Orders | Billing, Checkout, Channels |
| Damaged output only | Damaged factory |
| No change | None |

The suite checks seven negative controls, source fingerprint changes,
output repair, untouched timestamps and byte parity with a clean build.
The runtime oracle compares 1,500 cases over two catalogs, two revisions,
three rates and 125 lines on both HTTP and CLI.

## Activation cost

On Linux PHP 8.4.27 with CLI OPcache and JIT disabled, the median of
12 alternating batch means was 114.55 µs manually and 117.61 µs generated
for 100 activations per batch with a memory catalog. See [samples](samples.txt).
The generated path measured 2.7% slower in this run. Outliers and a single
process limit interpretation. This measures construction including manifest
verification. Steady request throughput and competitive parity remain open.
