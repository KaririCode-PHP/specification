# ADR-012 · ARFA developer experience and competitive performance

Proposed for review before FL-03. Applies to public API candidates across
the ecosystem. No change to the released specification or ARFA levels.

## Context

A shorter expression can hide an effect, multiply preparation work or
require navigating an inferred graph. F-01 measured a rebuild penalty.
The F-04 creation results changed direction between runs. A faster
microbenchmark cannot establish application performance.

## Decision

Start with a small object exposing a named business method, explicit
constructor dependencies and typed input and outcome. Keep rules near
their operation. Add a module boundary when responsibilities, public
contracts or lifetimes diverge. Require an isolated domain test without
the framework and an adapter substitution test. Keep ADR-011 as a tooling
experiment. Inferred graphs and builders are optional.

Preserve [ARFA 1.3 §6.2](../arfa/ARFA-1.3-SPECIFICATION.md). Bind a
prepared DPO to a named flow at the application boundary. Preserve
immutable transitions, versions, integrity, retention and explicit error
handling. Map protocol details at the edge. Observe each run and declare
which optional stages adaptation can affect on subsequent runs. Prohibit
skipping authorization, validation, audit or commit barriers. Rejections
and accumulated errors must block writes. Do not infer nonblocking I/O
from a promise type.

Use properties for facts, pure get-only hooks on eligible values for
cheap derivations and attributes for local metadata. No hidden queries
or effects on property access. Keep parsers and discovery at build time
where possible. Validate generated and direct paths against the same
outcome corpus. Never share actor, tenant or request state through a
compiled plan. Distinguish inferred dependencies from verified behavior
in editor and agent output.

## Admission and reversal

Require correctness, human and agent task evidence under the
[study](../proposals/fluency/study.md) and the
[performance protocol](../proposals/fluency/experience/README.md).
Do not trade one for another. Reject global speed rankings from isolated
workloads. On regression keep the direct implementation, withdraw the
candidate binding and reproduce the failing cell. A changed budget needs
a reviewed decision before collecting replacement results.
