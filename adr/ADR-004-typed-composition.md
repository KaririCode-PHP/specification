# ADR-004 · Encode legal continuations in types

Proposed for [F-01 §F2](../proposals/fluency/README.md).

## Context

A nonempty list of Stage instances proves cardinality but erases the relation
between adjacent payloads. H3 demonstrates a valid construction failing at run.

## Decision

Use distinct prepared, nonempty and executable types. Carry output through
PHPDoc templates and native closures. Require maximum-level analysis of
consumer examples and negative fixtures. Preserve explicit retention.
Lower persistent nodes once in source order to existing framework objects.
The public result stays Flow. No additional executor, reflective inference,
magic methods or generated proxy is admitted.

## Alternatives and consequences

A mutable chain aliases branches. A variadic factory is short but accepts
incompatible stages. Native PHP alone cannot enforce these generic relations.
Require diagnostics on both first and subsequent edges. A missed error,
invalid valid-case diagnostic or required suppression blocks acceptance.
Keep explicit composition for unsupported shapes. Remove the experimental
entry point if analyzer support fails. No persisted plan requires migration.
