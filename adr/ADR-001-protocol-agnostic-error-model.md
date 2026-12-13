# ADR-001: Protocol-agnostic error model

- Status: Accepted
- Scope: ecosystem (Specification 4.6.x, ARFA 1.3, every protocol package)
- Related: Spec §8.1 (failure taxonomy), §8.4 (exception hierarchy and PSR boundary), §23.6 (error handler); ARFA 1.3 §3.3 (step 13), §4.3.2, §7.2

## Context

A failure has one meaning, whatever protocol carried the request. Today the
meaning is lost at the edge:

- A `NotFound` exception answers HTTP 500 (runtime), `INTERNAL` (gRPC) and an
  opaque "Internal server error." (GraphQL, which only exposes `ClientSafe`).
- Four HTTP error bodies exist, each written by its own package (ratelimiter,
  tenancy, authenticator, and an unmerged middleware).
- Retry is decided in three places with different rules (service-client by
  status number, queue by a single exception type, circuit-breaker by class list).
- No package installs a global exception handler, although Spec §23.6 requires
  a generic message with a correlation ID in production.
- ARFA 1.3 defines `Protocol.encodeErrors` only for DPO errors (step 13). A
  failure in step 6 has no defined output, so each protocol invented one.

## Decision

1. **Classify once, encode per protocol.** A failure is classified into a
   category from the `kariricode/contract` exception family (and from the
   Result objects of Spec §8.1). Each protocol adapter encodes that category
   in its own `encodeErrors` (ARFA step 13). No protocol package depends on
   another protocol package for error encoding.
2. **Vocabulary.** The categories are the contract families plus five
   additions, each an interface and each with a documented edge answer:

   | Category | Source | HTTP | gRPC | CLI (sysexits) | Queue |
   | --- | --- | --- | --- | --- | --- |
   | Validation | `Validation` (also ValidationResult) | 422 with `errors[].pointer` | INVALID_ARGUMENT | 65 | dead-letter at once |
   | Protocol | `Protocol` | 400 | INVALID_ARGUMENT | 64 | dead-letter at once |
   | NotFound | `NotFound` | 404 | NOT_FOUND | 66 | dead-letter at once |
   | Unauthenticated (new) | authenticator denial | 401 + WWW-Authenticate | UNAUTHENTICATED | 77 | dead-letter at once |
   | PermissionDenied (new) | authorization denial | 403 | PERMISSION_DENIED | 77 | dead-letter at once |
   | Conflict (new, under Runtime) | optimistic lock | 409 | ABORTED | 75 | retry with backoff |
   | ResourceExhausted (new, under Runtime) | rate limit decision | 429 + Retry-After | RESOURCE_EXHAUSTED | 75 | retry after delay |
   | DeadlineExceeded (new, under Runtime) | timeout | 504 | DEADLINE_EXCEEDED | 75 | retry with backoff |
   | Runtime | `Runtime` | 503 + Retry-After when the delay is known, else 500 | UNAVAILABLE | 75 | retry with delay or backoff |
   | Configuration / ContainerFailure / uncategorised | `Configuration`, `ContainerFailure` | 500, generic message + correlation ID | INTERNAL | 78 / 70 | retry up to the limit, as today |

   New subfamilies of Runtime follow the precedent of
   `CallNotPermittedException`, so existing `catch (Runtime)` blocks keep working.
3. **Public text and internal text.** Only `Validation`, `Protocol`,
   `NotFound` and the new categories with a client-safe message expose their
   message. Every other category returns a generic message and a correlation
   ID. Diagnostics go to telemetry only. Debug output is never enabled in a
   production build (Spec §23.6). Security denials keep the reason code
   without the internal detail (CWE-209).
4. **Retry decisions read the category.** service-client, queue and
   circuit-breaker decide by category, not by status number or class name.
   Following gRPC's guidance, UNAVAILABLE means the same call can be retried,
   ABORTED means retry at a higher level, and FAILED_PRECONDITION means do not
   retry until the state changes.
5. **Protocol specifics.**
   - GraphQL: each failure is one entry in `errors[]`; `extensions.code` holds
     the category. The spec reserves `extensions` for implementers and asks
     services not to add other entries to the error object.
   - WebSocket: an application error travels as a message. The connection
     closes only when the connection itself fails: 1008 for authentication,
     1013 for overload, 1011 for an internal error (RFC 6455 §7.4.1 and IANA
     registry).
   - SSE: the HTTP status comes before the first event; after that, an error
     event ends the stream.
   - CLI: exit codes follow sysexits(3) and are opt-in, because 1 and 2 are
     already a contract for scripts.
6. **Process boundary.** `kariricode/error-handling` installs the global
   handlers (uncaught exceptions, PHP errors converted to `ErrorException`,
   fatal errors at shutdown). It reports once and is independent of any
   protocol.

## Consequences

- Visible changes ship as `Fixed` in each changelog: gRPC `NOT_FOUND` instead
  of `INTERNAL`; HTTP 404 instead of 500 for NotFound.
- The matrix becomes API. Changing a cell later is a breaking change, so this
  ADR is merged before the code that implements it.
- About 18 packages change, in minor releases. The HTTP problem-details
  middleware moves from the framework into kariricode/http.
- The orm throws `OptimisticLockException` where Spec §8.1 lists a conflict as
  a Result. Both paths are accepted for now; the orm correction is separate.

## Alternatives considered

1. **One translator in kariricode/error-handling.** Rejected: that package
   would know every protocol and change for each new one, which breaks the
   protocol-independence the ARFA separates.
2. **Each protocol package owns its own mapping from exceptions.** Rejected:
   the same failure keeps four meanings, and retry rules diverge. This is the
   current state.
3. **Chosen: classify once, encode per protocol.** Matches the Google AIP-193
   model (one canonical code set, rendered per transport) and Connect (one
   error, sent over gRPC, Connect and gRPC-Web).

## References

- Google, AIP-193 Errors; google.rpc.Code and its HTTP mapping.
- gRPC, Status codes and Error handling guides.
- Connect protocol reference (error codes, HTTP mapping, unary error encoding).
- IETF RFC 9457 (Problem Details for HTTP APIs), §3 and §3.2.
- IETF RFC 9110 §10.2.3 (Retry-After) and §15.
- IETF RFC 6455 §7.4.1 and the IANA WebSocket close-code registry.
- GraphQL specification, October 2021, §7.1.2 (Errors).
- sysexits(3), 4.0BSD origin.
- OWASP Top 10 2025, A10 (Mishandling of Exceptional Conditions); CWE-1445, CWE-209.
