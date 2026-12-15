# FL-09 · Discovering and compiling modules in PHP

Experimental decision for the FL-07 quote. PHP now discovers and builds
the factories directly. The [FL-08 compiler](../compiler/README.md) stays
as a differential oracle. The FL-06 Orders artifact remains a prerequisite.
No changes to released ARFA contracts or request processing.

## Reproduce

Use the FL-06 environment and the revisions pinned in the Fluency workflow.
Run in an isolated trusted checkout with PHP 8.4 and PDO SQLite.

```sh
php build.php
php test.php
php verify.php
```

Only the optional comparison below launches the old Python compiler.
Run it after both compilers have built their outputs.

```sh
php bench.php > samples.csv
```

## Evidence and policy

Class Discovery checks the first declaration per file. Parser enumerates
all top-level classes and interfaces in the two fixture directories and
tracks named construction and static calls, including aliases and grouped
imports. Reflection supplies constructors, properties, interfaces and
handler types. The probe executes trusted PHP during the build.

The [graph](generated/graph.json) records the source type, evidence kind
and target for each dependency. Checkout constructs Pricing Snapshot in
a method body. The global boot call is mapped explicitly to the Orders
factory. This rule is specific to this fixture. Dynamic construction
targets MUST fail. Indirect callable dispatch and arbitrary data flow
are outside the analysis.

Namespaces determine ownership with the legacy global Tariff assigned
to Pricing and other global types to Orders. Six discovered modules
contain twelve types. Imports, exports, root endpoint, scalar inputs and
the externally supplied catalog remain policy. New modules require an
import policy. The resolver follows constructor types from the root,
allowing one generated provider per module. Infrastructure implements
the port but the caller selects its instance.

Each build rescans sources. Compiler, source, provider and dependency
fingerprints bound regeneration to affected factories. Use a trusted
cache and fixed toolchain. Publish a complete staging tree only after
checks pass. A failed build may leave partial files.

## Acceptance

- Generated factories MUST match FL-08 byte for byte. The native outputs
  run against manual composition over 1,500 paired HTTP and CLI cases.
- Tests cover invalid imports, private and unknown references, dynamic
  construction, two kinds of cycles, missing bindings, missing root,
  stage drift, selective rebuilds and corruption repair.
- The fixture build MUST finish within 2 seconds of PHP script time and
  64 MiB of PHP allocator peak. These provisional CI ceilings allow
  runner variance and exclude process startup and native allocations.

On Linux PHP 8.4.27, twelve alternating fresh-process pairs gave median
unchanged build wall times of 36.62 ms for PHP and 49.92 ms for FL-08.
PHP reported a 4 MiB allocator peak throughout. [Raw samples](samples.csv)
include process startup. The implementations perform different discovery
work. These results describe this checkout only. Request throughput,
application-scale builds and third-party comparisons remain open.
