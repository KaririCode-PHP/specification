# Experimental ARFA evidence crosswalk

This review inventories all 45 entries in the [experimental catalog](experimental-requirements.json): 21 clause-derived entries and 24 checklist entries. The table below expands the clause-derived entries; the Appendix D routes link to each checklist predicate through its catalog ID. It is not normative, exhaustive, independently attested, or an admission decision. The [ARFA 1.3 text](ARFA-1.3-SPECIFICATION.md) remains authoritative. All 45 entries remain `unmapped`; the catalog's `evidenceRequired` states the proposed acceptance predicate, not an assigned verifier or result. D01 through D24 reproduce Appendix D in order. The minimum level is cumulative and capability identifies the responsible contract. A runtime claim needs all applicable checks across its components. A component observation cannot substitute for a runtime claim. Unmapped means that no trusted executable verifier has been assigned. Bind each result to the repository, revision, catalog digest, verifier digest and independently attested artifact.

## Subjects and existing evidence

- **CLI:** the [AST scanner candidate](https://github.com/KaririCode-PHP/cli/tree/ceaeac27ed1bced473f85de655984ac7193a8003) reports source findings only. Its optional project-declared domain namespace scopes the E-001 findings; it does not establish runtime applicability or conformance. Its CLI boundary tests and its [generated DPO test](https://github.com/KaririCode-PHP/cli/blob/c7508dbc0026153557340ae2eb17651c4ffcb854/integration/dpo/generated.php) are relevant partial observations. That executable DPO test runs real sanitization and validation, including normalized values and invalid inputs. It does not attest transformation, accumulation of multiple field errors, or integration into reference PayloadState.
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
| A1 | Not exercised | Check distinct immutable outputs for identity and data-changing transformations, preserved input, and the actual immutability enforcement. |
| A2 | Console dispatch is not a processor pipeline | Execute both groupings of the same ordered processors and compare resulting data, history, and errors. Repeat through the Future path for a Reactive claim. |
| A3 | Not exercised | Append multiple errors, preserve previous errors and their ordering, and verify that source state, data, version, hash, and unrelated metadata remain unchanged. |
| ERROR-COMPLETENESS | CLI error handling is not pipeline dispatch | Observe each real strategy and count handler invocations for matched and unmatched errors. Check that unmatched errors reach exactly one default handler and that every path recovers or terminates. |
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

## Appendix D verifier routing

Use the listed verifier families and the per-ID `evidenceRequired` values in the catalog. These are candidate routes, not a trusted executable registry. The 24 checklist items match Appendix D verbatim and in order: 13 Core, six Reactive additions, five Full additions. Including the 21 clause-derived entries gives cumulative plan sizes of **24 / 36 / 45**. Overlapping clauses and checklist entries may reuse one run only when its evidence evaluates each predicate separately.

| IDs | Candidate verifier | Acceptance boundary |
| --- | --- | --- |
| D01–D05 | PayloadState behavioral suite with mutation, identity, version and history fixtures | Invoke actual reference PayloadState; require independent checks of old/new state and retention semantics. |
| D06–D07 | Instrumented DPO-to-PayloadState integration | Observe all three phases and confirm rejected input never creates state or reaches transformation. |
| D08–D11 | Ordered pipeline and strategy contract suite | Observe the real processors and handler dispatch. §4.3.3 additionally needs exactly one handler for known and unmatched errors, including the default. A test covering the three custom actions alone is insufficient. |
| D12–D13 | Protocol round trips and per-execution telemetry suite | Exercise each claimed adapter; correlate telemetry for both success and failure. Resolve the scope of D13 versus §6.2's recommendation explicitly before admission. |
| D14–D19 | Real event-loop/Future integration plus an installed-runtime documentation check | Measure independent progress without reordering dependent stages; check blocking and rejection controls and verify the documented runtime. |
| D20–D24 | Reused-worker, adaptive-control, live-stream and memory suite | Observe multiple requests and reconnect/stream behavior as applicable; derive adaptation from prior observations and check retention against a predeclared bound. |

## First bounded pilot: Configurator

The pilot is the sealed-snapshot **component** contract on [Configurator `85c759b`](https://github.com/KaririCode-PHP/configurator/tree/85c759bd2e3857674119676a9e2435811cd3303d). It is not a Core runtime plan. Use the existing [behavioral tests](https://github.com/KaririCode-PHP/configurator/blob/85c759bd2e3857674119676a9e2435811cd3303d/tests/Conformance/SealedStateBehaviorTest.php) as candidate oracles:

| Predicate | Candidate tests | Required observation |
| --- | --- | --- |
| Input and published views are isolated | `sealedStateDoesNotExposeMutableInput`, `sealedStateDoesNotExposeNestedMutableOutput`, `sealedStateDoesNotRetainScalarReferences` | Mutating external state or a returned value leaves the published snapshot unchanged. |
| Failed publication is atomic | `failedSealPreservesUnpublishedState`, `unsupportedProcessorOutputLeavesRawConfigurationUnchanged` | The raw state is unchanged and the failed operation does not publish a snapshot. |
| Invalid shapes fail closed | `arrayCyclesFailBeforeProcessorsAndDoNotSeal`, `depthLimitIsEnforcedOnBothSidesOfTheBoundary`, `snapshotNodeBudgetHasExactBoundary` | Valid boundary cases pass; invalid cases fail without publication. |

A trusted runner must select and execute the oracles independently of the candidate, pinning repository, revision, catalog, policy, verifier, lock, environment and run identity. Check that a complete authenticated observation can satisfy the **approved component policy**, missing or inconsistent input cannot admit, and a verified counterexample takes precedence. No component policy approval or independently attested observation is recorded here. Do not assign these tests to runtime I1 or D01.

At [DevKit `6fb1085`](https://github.com/KaririCode-PHP/devkit/tree/6fb1085a237c4683f76b93904cf2800a69538185), the workflow's two Release Candidate jobs are intentionally limited to pushes to `main`. They attest/admit the DevKit PHAR and do not attest the Configurator behavioral report. Do not change the PR trigger or count a skipped job as a pass. The first real component admission needs the existing report evaluator plus a separately authorized issuer/workflow and reviewed policy; policy preflight or the GitHub CLI test double does not supply that evidence.

The [DevKit policy 0.2 candidate](https://github.com/KaririCode-PHP/devkit/blob/ecae4fdac9670acc3c94130b3fcf181794d19c52/docs/spec/EXPERIMENT-ARCHITECTURE-PREFLIGHT.md) distinguishes the verifier registry from authorization: every required ID must have an explicit binding to one registered verifier ID and its pinned digest. Registration alone does not satisfy that requirement. No entries in this catalog become mapped without a trusted policy assigning a verifier and review of its acceptance predicate.

## Gaps before an admission decision

1. Treat each predicate independently. The catalog now separates §4.1.1 from I1 and D02, and §4.3.3 from D11. No verifier is assigned, and the catalog still does not assert exhaustive coverage of the source.
2. Resolve the distinction between §6.3's concurrent execution wording and Algorithm 2's dependent chain. A test must not require dependent processors to run in parallel. Review recommendations in §6.2 separately from the §6.5 capability matrix; recommendations are not promoted to hard gates here.
3. Freeze the subject, policy, verifier, and applicability decision independently. For the Configurator pilot, use the existing sealed-snapshot tests as a candidate behavioral oracle and authenticate the result for the exact candidate revision from a trusted workflow. Require the verifier to reject unavailable, stale, or altered evidence. Do not reuse the observation for PayloadState I1.
4. Repeat for the reference runtime. Neither matching artifact digests, a verified attestation, nor a clean static scan by itself proves that the required runtime property was exercised or satisfied.
