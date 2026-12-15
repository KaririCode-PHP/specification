# ADR-011 · Derive a pure calculation from a requested result

Proposed for [FL-01 and FL-02](../proposals/fluency/design/README.md).
Limited to an experimental lab.

## Context

Changing a fee can require understanding a derived property, a public
contract and several deployments. A successful build cannot tell a
reviewer which customer-visible value changes. Different modules can
also produce the same type with different meanings.

## Decision

Try result-directed composition for small deterministic functions.
The application owns a closed set of named values and selected producers.
Compute required dependencies in reverse, generate readable PHP in forward
order and report the source of each step. Reject ambiguity. A human must
authorize substituting a supplied value and choose its trusted source.

Pair a static explanation with a distinguishing input from a bounded
before-and-after experiment. Mark direct observations separately from
possible dependencies. An empty sample of differences is inconclusive
outside that sample.

## Alternatives and consequences

Handwritten orchestration is the reference and the escape hatch.
An explicit pipeline preserves order where it matters. A universal
container resolving every type would obscure missing domain decisions.
The prototype introduces build work, an allowlist and a restricted PHP
subset. It cannot infer the legitimacy of a supplied price.

## Reversal

Replace the generated call sequence with direct PHP calls, retaining the
same functions, values and approval tests. Do not generalize to shared
packages without a second domain and measured comprehension gains.
Any inferred bypass of mandatory policy disqualifies the approach.
