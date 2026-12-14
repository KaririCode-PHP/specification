# ADR-003 · Component ownership of fluent APIs

Proposed for [F-01 §F1](../proposals/fluency/README.md). No public API change.

## Context

ARFA 1.3 §§3.2–3.5 separates processing from protocol adaptation.
A universal vocabulary can accidentally bind unrelated packages. In the
sampled PHP ecosystem, DataPath::with updates a path in sanitizer and
transformer, ValidationResult::with adds an error, RouteGroup::map binds
routes and Container::make resolves services. Renaming those methods would
also risk breaking named arguments.

## Decision

Keep expressions local. Share rules for interpreting calls. Preserve existing
meanings and signatures. For new APIs apply the following review checklist.

| Verb | Meaning in its receiver | Reject |
| --- | --- | --- |
| for | Select a target | Implicit global context |
| with | Derive a configured value | In-place mutation |
| through | Declare ordered stages | Hidden execution |
| using | Supply an explicit strategy | Locator lookup |
| when | Declare an explicit branch | Untyped join or skipped guard |
| map | Transform a value on a value receiver | Hidden persistence |
| observe | Register a listener | Modifying business output |
| build | Validate and return an executable | Running callbacks |
| run, runAsync | Execute immediately or return a promise respectively | Implicit blocking wait |

These are review constraints, never mandatory aliases. Only the F2 grammar
is available on the typed prototype. Retain domain names for specific actions.

## Consequences and reversal

Reject a shared facade, dynamic dispatcher and constructor-only factories
(specification §§13–19). This costs some local duplication. Require two
independent consumers, a dependency graph and removal test before extraction.
If either consumer requires a transport or service locator, retain explicit
construction and withdraw that expression.
