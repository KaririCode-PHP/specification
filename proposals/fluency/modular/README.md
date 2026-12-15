# FL-07 · Composing a quote across modules

Experimental decision for a read-only quote on 64-bit PHP 8.4. Keep the
[compiled Orders operation](../compiled/README.md) unchanged. Select a
catalog revision and a tax policy at activation. A worker can then share
the plan across two unary entry points.

```php
$plan = new Checkout\Plan(new Infrastructure\Sqlite($db), revision: 1, tax: new Billing\AddTax(750));
$endpoint = new Channels\EstimateEndpoint($plan);

$endpoint->http('{"quantity":2,"months":3,"zone":1}');
$endpoint->cli(['2', '3', '1']);
```

Both yield revision 1, net 7750 and tax 581 for a monthly price of
1250 cents. The HTTP adapter returns status and body. The CLI adapter
returns exit code and a newline-terminated record.

## Contract

- Pricing owns Catalog. Infrastructure implements it with memory or
  SQLite. Each revision MUST identify one immutable monthly price in
  1 through 1,000,000 cents. Publishers must enforce immutability.
  Absence, invalid prices and storage errors MUST prevent activation.
  An active plan retains its snapshot until explicitly replaced.
- Orders consumes Tariff and produces Estimate. Billing imports only
  Estimate from Orders. Tax uses integer basis points from 0 through
  10,000 with half-up rounding to cents. The rate is illustrative.
  Revision identifies the price only. This is no binding purchase offer.
- Checkout owns the stage order. The compiled preparation MUST reject
  invalid input before state exists. Success advances Line to Estimate
  to Billing Quote at versions 1, 2 and 3 with full history. The framework
  records both stage durations. No adapter executes inside the pipeline.
- Channels owns decoding and encoding. HTTP accepts JSON integers and
  maps malformed JSON to 400 and rejected input to 422. CLI requires
  three canonical decimal strings and signals rejection with exit 2.
  Neither can choose the catalog, revision or rate.

This composes existing PHP stages at activation. Only Orders is generated
and covered by the FL-06 manifest. Pricing and Billing use namespaces.
Orders retains its original global types. A general module compiler,
live network servers, duplicate JSON key detection, transactional writes
and the [protected persistence contract](../persistence/README.md)
remain outside this experiment.

## Evidence

Use the FL-06 environment with PDO SQLite and run from this directory.

```sh
php test.php
php -d opcache.enable_cli=1 -d opcache.jit=off bench.php > samples.csv
```

The matrix pairs both channels across 125 inputs, two revisions and two
adapters. It checks ordered errors, independent totals, stage order,
metadata and history. Additional probes cover decoding, attempted revision
selection, missing prices, invalid prices and loss of the backing table.

On Linux PHP 8.4.27, median batch means were 5946 ns for memory-backed
activation, 5899 ns for SQLite-backed activation and 6224 ns for cached
FL-04 preparation with the same tax stage. One process warmed each path
for 5000 runs and rotated 12 batches per path with 5000 runs each and
20% rejections. Measurements include outcome checks and exclude binding,
I/O and codecs. Both compiled paths execute identical work after activation.
Their spread illustrates noise. No adapter ranking, competitive advantage
or production latency guarantee follows from this sample.
