# FL-10 · Declaring a quote in PHP

Experimental decision for the FL-07 quote. Keep stage names visible because
they identify observations. Declare their order once in [quote.php](quote.php).

```php
return [
    'estimate' => EstimateOrder::class,
    'tax' => Billing\AddTax::class,
];
```

After compilation a trusted composition root selects a catalog and scope.

```php
require __DIR__ . '/runtime.php';
$quote = Generated\Channels(new Infrastructure\Memory([1 => 1250]), revision: 1, basisPoints: 750);
[$exit, $json] = $quote->cli(['2', '3', '1']);
```

The answer is revision 1, net 7750 and tax 581. HTTP uses the same quote.
SQLite can replace Memory. No input selects the adapter or the tax rate.

## Contract and boundaries

- Read the promoted public integer properties of the readonly Line in
  constructor order. Require one existing KaririCode Validate range per
  property. Reject nullable, optional, hooked or unsupported fields. A
  missing range has no safe default for this calculation.
- Generate exact shape and integer checks, ordered range errors, identity
  transformation and named construction. Parsing textual CLI arguments
  remains a channel responsibility. Rejection precedes state creation.
- Check consecutive unary handle signatures from Line through Estimate
  to Billing Quote. Require full retention and preserve the stage labels.
  The application chooses the order. The compiler checks type compatibility.
- The quote profile fixes its two handlers, price binding, CLI field order,
  templates and allowed exports. The generated Plan imports EstimateOrder
  and Orders Prepare directly. The native compiler verifies the graph
  and emits the three factories. No FL-06 artifact or Python step is
  required for this path. Other experiments still use Python.
- Build in a trusted, isolated checkout. Discard failed staging trees.
  Deploy the complete immutable set. The runtime checks hashes before
  loading generated code. The manifest assumes trusted distribution.
  Reflection and parsing run only during compilation.

## Reproduction

Use PHP 8.4 with PDO SQLite and the EXAMPLES, PARSER and DISCOVERY paths
from [FL-09](../native/README.md). Use the same pinned dependencies.

```sh
php build.php
bash check.sh
bash bench.sh > samples.csv
```

The check copies sources without generated artifacts or earlier compilers
except the two native PHP library files. It builds and runs with an empty
executable search path, compares all generated files, detects tampering,
repairs the affected file and tests a one-property range change. Seven
negative cases exercise declaration diagnostics. Separate processes compare
1,500 pairs of HTTP and CLI responses, state hashes, versions, history
lengths, metadata, stages and errors against FL-09, plus 60 malformed HTTP
requests. Each successful run also checks history integrity.

## Evidence and promotion

Application wiring shrinks from 26 lines in the handwritten FL-07 Plan
used by FL-09 to four in quote.php. Count nonblank lines excluding the
PHP opening tag and strict types declaration. Domain classes and channels
are shared. Compiler and template complexity is outside this count.
The reduction applies to this prepared quote profile only.

Linux PHP 8.4.27, CLI OPcache enabled, JIT off. Twelve alternating pairs
of fresh processes used memory pricing, 500 warmups and 5,000 timed flow
calls per process with 20% rejected. Medians of [samples](samples.csv)
exclude channel codecs from flow timing. Load includes first activation.

| Profile | Load ms | Mean µs | p95 µs | p99 µs | PHP peak MiB |
| --- | ---: | ---: | ---: | ---: | ---: |
| FL-09 | 3.590 | 5.998 | 6.986 | 16.164 | 2 |
| FL-10 | 3.690 | 6.138 | 7.081 | 16.540 | 2 |

The observed mean was 2.3% higher. Keep performance parity open pending
independent replication. The provisional build ceilings remain 2 seconds
and 64 MiB of PHP allocator peak.

Before promotion, counterbalance both variants across human and agent
sessions. Ask each participant to trace an invalid input, change a range
and explain the revision boundary. Record correctness against hidden
cases, time, files touched and unsupported guesses separately per cohort.
No usability study or competitive performance claim follows from line count.
