# Experimental ARFA evidence crosswalk

This review maps the original 19 entries in the [experimental catalog](experimental-requirements.json) to candidate verification methods. It is not normative, exhaustive, independently attested, or an admission decision. The [ARFA 1.3 text](ARFA-1.3-SPECIFICATION.md) remains authoritative. The catalog still marks these entries `unmapped`; this document supplies proposed evidence requirements in the evidenceRequired field. D01 through D24 reproduce Appendix D in order. The minimum level is cumulative and capability identifies the responsible contract. A runtime claim needs all applicable checks across its components. A component observation cannot substitute for a runtime claim. Unmapped means that no trusted executable verifier has been assigned. Bind each result to the repository, revision, catalog digest, verifier digest and independently attested artifact.

## Subjects and existing evidence

- **CLI:** the [earlier eight-rule AST scanner](https://github.com/KaririCode-PHP/cli/tree/c7508dbc0026153557340ae2eb17651c4ffcb854) reports source findings only. Its CLI boundary tests and its [generated DPO test](https://github.com/KaririCode-PHP/cli/blob/c7508dbc0026153557340ae2eb17651c4ffcb854/integration/dpo/generated.php) are relevant partial observations. That executable DPO test runs real sanitization and validation, including normalized values and invalid inputs. It does not attest transformation, accumulation of multiple field errors, or integration into reference PayloadState.
- **Configurator:** [PR #13 at `85c759b`](https://github.com/KaririCode-PHP/configurator/tree/85c759bd2e3857674119676a9e2435811cd3303d) is a candidate for an independent observation of *its own* sealed-snapshot isolation. That does not establish PayloadState I1 or the other state invariants.
- **DevKit:** the [experimental verifier at `98a49d6`](https://github.com/KaririCode-PHP/devkit/tree/98a49d6d0bbbddfaf40723e1d709f4e0dc1cd2d9) separates policy preflight from attested observation evaluation. Its CI and policy preflight do not attest the subjects above.

“Not exercised by the CLI” describes the subject of the current tests. It is not an exemption, a change to declared metadata, or permission to omit a requirement from a claim about the reference runtime.

## Catalog entries and evidence needed

IDs below share the `ARFA-1.3-` prefix. All runtime cases require the actual implementation rather than a stub that returns an expected result.

| ID | CLI evidence and scope | Candidate verification for the owning runtime |
| --- | --- | --- |
| I1 | Not exercised | Execute a transformation and check old fields, nested values, caller aliases, and getter-returned values remain unchanged. |
| I2 | Not exercised | Check sequential, identity, and revert transformations increment version once; a version is never reused and the source state stays unchanged. |
| I3 | Not exercised | Check the bound against version, actual retention behavior, and equality in Full mode. Review documentation of the active retention policy and auditability. |
| I4 | Not exercised | Use a fixed serialized payload and known SHA-256 result. Verify that error/metadata changes leave the data hash unchanged and data changes use the new serialized bytes. |
| A2 | Console dispatch is not a processor pipeline | Execute both groupings of the same ordered processors and compare resulting data, history, and errors. Repeat through the Future path for a Reactive claim. |
| A3 | Not exercised | Append multiple errors, preserve previous errors and their ordering, and verify that source state, data, version, hash, and unrelated metadata remain unchanged. |
| L1-DPO | Sanitization and validation exercised in the generated DPO | Execute the full sanitize → validate → transform path, and prove typed outcomes, accumulated validation errors, no transform on failure, and DPO-to-PayloadState integration. |
| L1-SYNC | Generator wiring does not demonstrate execution | Exercise Algorithm 1 with empty, single-stage, and multistage pipelines, verifying predecessor state, error behavior, order, and final state. |
| L1-PROTOCOL | CLI command and input/output boundary only | Compare the same operation and error contract through supported HTTP, CLI, unary gRPC, and GraphQL query/mutation adapters without protocol dependencies in the operation. |
| L2-FUTURE | Outside the CLI tests' Core scope | Verify resolution, composition, rejected Futures, and failure propagation using the supported asynchronous implementation. |
| L2-LOOP | Outside Core scope | Observe the real event loop continuing to run independent scheduled work while an operation is waiting. |
| L2-PIPELINE | Outside Core scope | Exercise Algorithm 2 and show independent work can overlap without changing dependent-stage order, state, or errors. |
| L2-IO | Outside Core scope | Exercise each declared external I/O boundary with real configured drivers while progress is observable, including DB, HTTP, filesystem, and Redis where present. |
| L2-DOC | Outside Core scope | Review version-pinned docs for the required event-loop dependency and forbidden blocking calls; confirm the guidance matches supported runtimes. |
| L2-DETECT | Outside Core scope | Produce an observable diagnostic with a controlled blocking operation and verify its absence in the non-blocking control. |
| L3-WORKER | A scaffold is not deployed evidence | Run multiple requests in the same worker and verify state isolation, resource lifetime, and start/stop behavior. |
| L3-STREAM | Outside Core scope | Exercise real WebSocket, SSE, and bidirectional stream clients end to end and reconcile the protocol matrix in §6.5. |
| L3-METRICS | Outside Core scope | Show that measurements from one request persist and are available to a later request through the configured store. |
| L3-ADAPT | Outside Core scope | Seed earlier requests and demonstrate a later reconfiguration caused by the collected metrics; a control sequence must not trigger the change. |

## Gaps before an admission decision

1. Review omissions in the experimental catalog against the source. In particular, §4.1.1's fresh immutable result and preserved input are not a separate entry; I2 omits the revert clause, I3 omits bounds and written policy, and A3 omits preservation of version and hash. Review the total error-handling rule in §4.3.3 as well.
2. Resolve the distinction between §6.3's concurrent execution wording and Algorithm 2's dependent chain. A test must not require dependent processors to run in parallel. Review recommendations in §6.2 separately from the §6.5 capability matrix; recommendations are not promoted to hard gates here.
3. Freeze the subject, policy, verifier, and applicability decision independently. For the Configurator pilot, use the existing sealed-snapshot tests as a candidate behavioral oracle and authenticate the result for the exact candidate revision from a trusted workflow. Require the verifier to reject unavailable, stale, or altered evidence. Do not reuse the observation for PayloadState I1.
4. Repeat for the reference runtime. Neither matching artifact digests, a verified attestation, nor a clean static scan by itself proves that the required runtime property was exercised or satisfied.
