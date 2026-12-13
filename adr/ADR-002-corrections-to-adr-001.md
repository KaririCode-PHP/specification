# ADR-002: Corrections to ADR-001, from its implementation

- Status: Accepted
- Scope: ecosystem (Specification 4.6.x, ARFA 1.3, the packages ADR-001 changes)
- Related: ADR-001; kariricode/async-primitives ADR-004, ADR-011 and ADR-012; kariricode/queue ADR-018; kariricode/websocket ADR-007; kariricode/exception ADR-005; kariricode/orm ADR-021; kariricode/tenancy ADR-012; kariricode/authenticator ADR-013

## Context

ADR-001 was merged before the code that implements it, and its matrix
became API. Implementing it in the protocol packages, the retry packages
and the producers, on 2026-12-12, found two cells that do not say what the
released packages do, and three questions the ADR left open. An accepted
record is not edited (Spec §17.3), so this record corrects it.

1. **The queue cell of the last row.** For "Configuration / ContainerFailure
   / uncategorised" the queue column reads "retry up to the limit, as
   today". That was not today: the queue takes its default classification
   from kariricode/async-primitives, whose ADR-004 retried a contract
   failure only in the Runtime family. A Configuration or ContainerFailure
   failure went to the dead-letter queue at once; only a failure with no
   family was retried. kariricode/queue 4.1.0 keeps that (its ADR-018).
2. **WebSocket close codes.** Decision 5 closes "1013 for overload" without
   naming the category. kariricode/websocket 4.1.0 closes with 1013 for a
   Runtime failure, the service being temporarily unavailable, and sends a
   ResourceExhausted failure, the limit of one caller, as an error message
   that carries its delay (its ADR-007).
3. **How an existing exception joins a new family.** ADR-001 named the new
   categories, not how a released exception takes one in a minor release.
   Moving an exception to another base class breaks a `catch` of the old
   base.
4. **The orm.** ADR-001 left "the orm correction" for later.
5. **ARFA step 13.** ARFA 1.3 defines `Protocol.encodeErrors` for the
   errors of a DPO only. Decision 1 has each adapter encode a failure
   raised at any step. ARFA 1.3 is kept as released (`arfa/README.md`).

## Decision

1. The queue column of the last row reads: Configuration and
   ContainerFailure, dead-letter at once; uncategorised, retry up to the
   limit, unless the failure is an engine `\Error` or a `\LogicException`.
   The HTTP, gRPC and CLI columns of that row do not change.
2. WebSocket closes the connection with 1008 for Unauthenticated, 1013 for
   Runtime, and 1011 for Configuration, ContainerFailure and uncategorised
   failures. Every other category, ResourceExhausted and DeadlineExceeded
   included, travels as an error message, and the connection stays open.
3. A released exception joins a family of ADR-001 by implementing its
   interface and keeping its base class; its next major release moves it to
   the base of the family in kariricode/exception. When a class carries two
   families, `Category::of()` decides, in the order kariricode/exception
   ADR-005 fixes: the subfamilies of Runtime before Runtime, and
   Unauthenticated and PermissionDenied before NotFound, Protocol and
   Validation. The 2026-12-12 releases follow it: orm 5.1.0
   (`OptimisticLockException`, Conflict), async-primitives 4.3.0
   (`TimeoutException`, DeadlineExceeded), tenancy 4.3.0
   (`TenantNotActiveException`, PermissionDenied over Validation) and
   authenticator 5.2.0 (its denials, Unauthenticated and ResourceExhausted).
4. The orm correction is orm 5.1.0 (its ADR-021): the exception path of an
   optimistic lock is a Conflict. A Result for a conflict, as Spec §8.1
   lists it, stays possible.
5. For the next ARFA version: `Protocol.encodeErrors` takes the
   classification of a failure raised at any step (kariricode/exception's
   `Failure`), not only the errors of a DPO at step 13.

## Consequences

- No package changes: each correction records what the released packages
  already do. ADR-001 read with this record is the API.
- A catch of a released base keeps working across a minor release; a
  producer that wants the base of its new family waits for a major one.
- ARFA 1.3 stays byte for byte; item 5 is input for its next version.

## Alternatives considered

1. **Retry Configuration and ContainerFailure in the queue, as the cell
   read.** Rejected: the cell claimed no change ("as today"), and a
   configuration that fails fails again on every retry.
2. **Close a WebSocket connection with 1013 for ResourceExhausted.**
   Rejected: the limit is one caller's, often for one kind of message;
   closing drops every subscription the connection holds, while the
   message already carries the delay.
3. **Move each exception to the base of its new family at once.** Rejected:
   a `catch` of the old base would stop matching in a minor release.
4. **Edit ADR-001.** Rejected: an accepted record is not edited.

## References

- ADR-001, decisions 1, 4 and 5, and its consequences.
- KaririCode Spec V4.3.3 §8.1, §17.3, §32.3; ARFA 1.3 §3.3, step 13.
- IETF RFC 6455 §7.4.1 and the IANA WebSocket close-code registry.
- kariricode/async-primitives ADR-004 and ADR-011, kariricode/queue ADR-018,
  kariricode/websocket ADR-007, kariricode/exception ADR-005.
