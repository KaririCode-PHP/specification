# KaririCode Specification V4.12.0 — Part IV — Security

> **KaririCode Specification V4.12.0 · ARFA 1.3** — §20–§24: Security Philosophy, OWASP Top 10:2025 & ASVS 5.0 maps, Controls, the fail-closed Security Gate, `SECURITY.md`, Vulnerability Handling, and who runs and who decides the gate. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 20. Security Philosophy

Secure **by design**, not after the fact (A06:2025). Four tenets:

1. **Defense in depth** — no single control is trusted alone.
2. **Fail closed** — every error on a security path resolves to the safe state (§8.3).
3. **Least privilege** — components request the narrowest capability they need.
4. **Validated boundaries** — input is validated/encoded at the edge; the domain trusts its types thereafter (§6).

**Cross-cutting rules.**

- **20.1 Input is hostile until validated.** Every external input passes Sanitize → Validate before becoming a domain type (Sanitizer/Validator components).
- **20.2 Output is encoded for its sink.** Context-aware encoding for HTML, SQL, shell, URL (ASVS ch. 1, Encoding & Sanitization).
- **20.3 Secrets never in code or logs.** Sourced from environment/secret store; redacted in telemetry.
- **20.4 Never roll your own crypto (E-019).** Zero-dependency applies to **runtime business logic**; cryptography, hashing, and randomness **must** use PHP-core primitives — `sodium_*`, `openssl_*`, `password_hash()` (Argon2id), `random_bytes()`/`random_int()`. Core extensions are not Composer dependencies, and dev tooling is exempt (§19.6). This honors the principle while closing A04:2025.

## 21. OWASP Top 10:2025 Mapping

Reflects the OWASP Top 10:2025 (8th edition; final release January 2026), including its two new categories and the consolidation of SSRF into Broken Access Control.

| Rank | Category (2025) | KaririCode control |
| --- | --- | --- |
| **A01** | Broken Access Control (SSRF folded in) | Authorization; deny-by-default; fail-closed authz (§8.3); SSRF allow-list on outbound URLs |
| **A02** | Security Misconfiguration | Secure defaults; Dotenv schema validation; no debug output in production (§23.6); XML without entity substitution (§23.8); forbidden configuration settings (§23.9) |
| **A03** | **Software Supply Chain Failures** *(new)* | Zero runtime Composer deps (§20.4); committed `composer.lock` and `devkit.lock` (§19.6), both audited (§24.2); SBOM, signed tags and verified build provenance (§32.2); hardened CI (§32.1) |
| **A04** | Cryptographic Failures | Core crypto only (§20.4); Argon2id; TLS-only, verification never disabled (§23.3); post-quantum awareness per ASVS 5.0 |
| **A05** | Injection (XSS, SQLi, command) | Parameterized queries (Database/ORM); context-aware encoding; no string-built queries, dynamic `eval()` or shell (§23.1); taint analysis (§24.2) |
| **A06** | Insecure Design | Threat model per component (§24.5); value objects exclude illegal states (§6); secure-by-design tenets (§20) |
| **A07** | Authentication Failures | Authenticator; NIST SP 800-63B-4-aligned password rules; rate limiting; secure session/token handling, no session id in URLs (§23.9) |
| **A08** | Software or Data Integrity Failures | Checksums and verified build provenance (§32.2); `unserialize()` only with an explicit `allowed_classes` list, never on untrusted data (§23.4) |
| **A09** | Security Logging & Alerting Failures | Observability: structured security events, correlation IDs, alerting hooks, **PII redaction** |
| **A10** | **Mishandling of Exceptional Conditions** *(new)* | Domain Result objects + fail-closed (§8.1–8.3); structured exception hierarchy (§8.4); no fail-open `catch`; no stack traces to users; a security check that did not complete never passes (§24.1) |

## 22. OWASP ASVS 5.0 Alignment

The baseline is the OWASP Application Security Verification Standard 5.0 (released May 2025): roughly 350 requirements across 17 chapters, with three verification levels. KaririCode targets:

| ASVS Level | Meaning | KaririCode requirement |
| --- | --- | --- |
| **L1** | Baseline, broadly applicable | **Minimum** for every component |
| **L2** | Apps handling sensitive data (recommended default) | **Required** for Authenticator, Authorization, Database, ORM, NoSQL, HTTP, Tenancy |
| **L3** | Critical/high-assurance | Target for multi-tenant isolation and cryptographic components |

ASVS 5.0 modernizations adopted: password rules aligned to NIST SP 800-63; updated cryptography guidance with post-quantum considerations; the dedicated web-frontend-security chapter; and the self-contained-tokens chapter for JWT-style credentials. Each component records its verified ASVS level in `composer.json` (§4) and, in its `SECURITY.md` (§24.5), maps each satisfied requirement ID (e.g., `1.2.x` Injection Prevention) to the test that verifies it; a requirement without a test is not claimed.

## 23. Concrete Controls

Each prohibition names the weakness it prevents (MITRE CWE), so a finding can be traced to its rule; §24.2 lists the checks that detect them.

- **23.1 Injection (A05).** Parameterized statements everywhere: a SQL statement is never built by concatenating or interpolating a value (CWE-89), and the query builder forbids raw interpolation. `eval()` never receives anything but a literal (CWE-95). Shell execution prohibited; where unavoidable, arguments via `escapeshellarg()`, never concatenated (CWE-78).
- **23.2 Access control (A01).** Deny-by-default. Every protected action passes an explicit `authorize()` whose error path denies (§8.3). Outbound URLs validated against an allow-list (SSRF).
- **23.3 Crypto (A04).** Passwords: Argon2id through `password_hash()`, never a fast digest such as `md5()`, `sha1()` or `hash('sha256', …)` (CWE-916). Encryption: libsodium for symmetric and authenticated encryption; no block cipher in ECB mode (CWE-327). Tokens: `random_bytes()` or `random_int()`, never derived from `uniqid()`, `rand()`, `mt_rand()`, `time()` or `microtime()` (CWE-338). Secrets compared in constant time (`hash_equals`). TLS: peer and host verification are never disabled; `CURLOPT_SSL_VERIFYPEER`, `CURLOPT_SSL_VERIFYHOST` and the stream-context options `verify_peer` and `verify_peer_name` keep their defaults (CWE-295). No `md5`/`sha1`/`mt_rand` for any security purpose.
- **23.4 Integrity (A08).** No `unserialize()` of untrusted input; where `unserialize()` cannot be avoided, it receives an explicit `allowed_classes` list, never the default that admits every class (CWE-502). Prefer signed JSON or `igbinary` with HMAC; verify the checksum and provenance of an artifact before using it (§32.2).
- **23.5 Secrets (A03/A04).** Dotenv loads secrets from the environment with schema validation; secrets typed and never logged; secret scanning (§24.2) fails the gate on detected leakage. There is no ignore list: a secret-shaped test fixture is generated when the test runs, never committed.
- **23.6 Configuration & errors (A02/A10).** Production error handler returns a generic message + correlation ID to the user and full diagnostics only to telemetry. Debug mode cannot be enabled in production builds.
- **23.7 Logging & telemetry (A09).** Structured, correlated security events; PII/secrets redacted by a mandatory processor; alerting thresholds per security-event class.
- **23.8 XML (A02).** Untrusted XML is parsed with entity substitution and DTD loading off, as libxml 2.9 and later leave them: no `LIBXML_NOENT`, `LIBXML_DTDLOAD` or `LIBXML_DTDVALID` option, and no `libxml_disable_entity_loader(false)`, a call deprecated since PHP 8.0 (CWE-611). Where PHP 8.4 runs with libxml 2.13 or later, pass `LIBXML_NO_XXE` as well.
- **23.9 Configuration files (A02/A03).** Configuration is code; a component ships or builds none of these settings:
  - **`php.ini` for production:** `display_errors` on (CWE-209); `allow_url_include` on (CWE-98); a session id accepted from or written into the URL, that is `session.use_only_cookies` off or `session.use_trans_sid` on (CWE-384).
  - **`composer.json`:** `secure-http` set to `false` or `disable-tls` to `true` (CWE-319); `allow-plugins` set to `true` instead of an explicit list (CWE-829).
  - **Dockerfile:** a base image without a tag or digest, or tagged `latest` (CWE-829); a downloaded script piped into a shell or into PHP (CWE-494); a final stage whose last `USER` is root (CWE-250).
  - **CI workflows:** the rules of §32.1.

## 24. Security Conformance Gate

A component does not ship unless: its declared **ASVS level** requirements are documented and tested (§24.5); a **threat model** exists (§24.5); the **supply-chain** controls hold (§32.1, §32.2); the **fail-closed** suite passes (inject faults into security paths; assert deny/reject); and the **automated checks** of §24.2 end `passed` under §24.1–§24.4. Gate G6 (§29.3) is this gate. KaririCode Devkit (`kcode security:scan`, `kcode secret:scan`; since 1.5.0) is the reference executor of the automated checks; another toolchain conforms when it meets the same rules. No executor decides the gate, and no component waits for a release of one (§24.7).

### 24.1 Verdict: passed, failed or incomplete  *(E-054)*

A security check ends in exactly one of three results, and only one of them ships:

| Result | Meaning | Exit status |
| --- | --- | --- |
| `passed` | every required check ran to completion and no finding blocks | 0 |
| `failed` | every required check completed and at least one finding blocks | 1 |
| `incomplete` | a required check is missing, was left out, did not finish, timed out, crashed or wrote malformed or partial output, or the input was invalid | 2 |

**Incomplete never passes**, even when no finding was reported, and it stays `incomplete` when findings also block. A missing tool, a timeout or an unreadable report is an absence of evidence, not an absence of findings (fail closed, §20). A `passed` result says that the configured checks found nothing on that revision; it is not proof that the component is secure.

### 24.2 Required checks

| Check | Detects | Reference |
| --- | --- | --- |
| Dependency audit | published advisories for the packages of `composer.lock` **and** of the toolchain lock `devkit.lock` (§19.6) | `composer audit --locked`, also with `--working-dir=.kcode`; providers `composer-audit` and `composer-audit-toolchain` |
| Taint analysis | untrusted data that reaches a SQL, HTML, shell, file, include or other sink | Psalm `--taint-analysis` (provider `psalm-taint`) |
| Code rules | the constructs of §23.1, §23.3, §23.4 and §23.8 that a pattern can match | Devkit's eight PHP rules: Semgrep (`semgrep`) or admitted OpenGrep (`opengrep`) |
| Configuration rules | the settings §23.9 and §32.1 forbid | Devkit's twelve configuration rules: Semgrep (`semgrep-config`) or admitted OpenGrep (`opengrep-config`) |
| Secret scanning | credentials committed to the tree | `kcode secret:scan --self-test`, `kcode secret:scan` and Gitleaks (provider `gitleaks`) |
| Fail-closed suite | security paths that fail open | the PHPUnit tests grouped as `fail-closed`: faults injected into a security path must end in deny or reject |

**Alternative rule engine (E-098).** The owner explicitly selects a separately admitted provider for each of the code and configuration checks. Semgrep remains supported; OpenGrep is optional, not an automatic fallback. Both checks remain mandatory along with all other checks in the table. If the owner requires both engines for a check, every required provider must complete and each blocking finding blocks. No missing engine is inferred from the other.

Admission of a new engine or version requires the verified executable provenance and hash, unchanged shipped rule bytes, and a reproducible differential test against the complete labeled DevKit code and configuration corpus: exact rules, locations, severity and classification, including the known misses and false alarms. Additional controls exercise supported PHP syntax, actual malformed syntax and configuration, explicit file inventory, suppression markers, ignore files, malformed or missing report fields, unsupported versions, timeouts and tampered evidence. A parser error, skipped rule, missing file, or report identity mismatch makes the check incomplete even when the process exits zero. Every reported finding is evaluated, including one marked ignored by the engine; an exit status cannot waive a blocking finding. The evidence names the actual provider, version and executable digest, not an alias. These bounded tests establish conformance to the governed rules, not general equivalence of scanners.

Each tool has documented blind spots: taint sources it does not model, rules that read one file at a time, low-entropy secrets. The checks reduce specific risks; they replace neither the threat model (§24.5) nor review (G3).

### 24.3 Policy and suppressions

- **The owner decides, not the scanned code.** The policy and the check configuration come from the component owner, are versioned, and are bound to each run by SHA-256; no file inside the scanned tree can relax them.
- **Threshold.** A finding blocks when its severity is at or above the policy's `minimum_blocking_severity`, which is `medium` or stricter. At `medium`, every finding of the reference rules for §23 blocks, because they grade those constructs `medium` or `high`, except `display_errors` in a `php.ini`: it is graded `low` and is reported without blocking, since a development `php.ini` may enable it.
- **Unknown severity always blocks.** A tool that grades no severity (Psalm's taint analysis) blocks on every finding. Confidence never waives a finding.
- **No in-source suppression.** `nosemgrep`, `@psalm-suppress` of a `Tainted…` issue, `.gitleaksignore`, ignore files and baselines do not hide a security finding. A false positive is resolved by code the tool can see is safe, or by a reviewed change to the owner's rules that records why.
- **Pinned tools.** Every executable that decides the result is pinned by absolute path and SHA-256 and checked before it runs; a mismatch refuses the run (`incomplete`), and nothing is installed or substituted implicitly.

### 24.4 Evidence

A security run that gates a release leaves evidence another machine can check:

- **Normalized findings.** Each finding records the tool, its version and SHA-256, the rule, the category, the subject (a relative path and line for source), the severity (`unknown`, `info`, `low`, `medium`, `high`, `critical`), the confidence, and the CWE or CVE when known. Its fingerprint is the SHA-256 of a canonical identity subset, so a finding keeps its id across runs.
- **Bound context.** The record binds the revision, the SHA-256 of the source, whether the tree was dirty, the run id, and the digests of the configuration and of the policy; a record presented for another context is rejected.
- **Recomputed decision.** Verification recomputes the decision from the recorded reports against a SHA-256 supplied apart from the record, with a program that shares no code with the one that wrote it (§24.7). A recorded verdict is never trusted, and a verified record can still hold a failed or incomplete run.
- **Formats.** One JSON record, plus SARIF 2.1.0 for code-scanning tools; raw tool output and secret values stay out.
- **Limits.** A digest is a consistency check, not a signature: whoever can replace both the record and its digest can replace the result, so the digest travels apart from the files (for example, as a CI job output).

### 24.5 Security documentation (`SECURITY.md`)  *(E-058)*

Every component keeps a root `SECURITY.md` with:

1. **Supported versions:** which releases receive security fixes.
2. **Reporting:** a private channel (the repository's private vulnerability reporting, or a confidential address), what to include, and a request not to put vulnerability details in public issues.
3. **Threat model:** assets, actors and trust boundaries (STRIDE-informed), then one row per threat with the control in this component, the residual risk and the ASVS 5.0 requirement the control serves. Threats are hypotheses drawn from the boundaries, not confirmed exploits.
4. **ASVS map:** each claimed requirement (§22) with the test that verifies it.
5. **Supply chain:** the runtime dependencies and why each is needed, the committed locks, how both locks are audited, how the SBOM is produced and how releases are tagged (§32.2).

The README links to it from its *Security* section (§17).

### 24.6 Vulnerability handling  *(E-058)*

Maintainers handle a report in this order, after ISO/IEC 30111 (handling) and ISO/IEC 29147 (disclosure):

1. Receive it privately, give it a private tracking id, and restrict access to the people who need it.
2. Acknowledge it; reproduce it only in an authorized, isolated environment.
3. Assess impact and exploitability; record the CWE, the CVE and the CVSS version and vector when known, and never invent a score.
4. Agree on remediation and disclosure with the reporter; exposed secrets are revoked through their owner.
5. Fix it privately, with a regression test that holds no real credential and no exploit material.
6. Validate the fixed revision through every gate (§29.1, §24).
7. Release the fix with an advisory that names the affected and fixed versions; request a CVE where one applies, without promising it; credit the reporter only with permission.
8. Review the residual risk and what the process should change.

**Targets, not guarantees:** acknowledgement within 7 calendar days and triage within 14. Exploited vulnerabilities and exposed credentials come first.

### 24.7 Who runs the gate, and who decides  *(E-103)*

The gate belongs to this specification, not to a tool. Four parties take part, and none does the work of another:

| Party | Its part | Its limit |
| --- | --- | --- |
| This specification | the checks (§24.2), the results (§24.1), the rules of the policy (§24.3), the receipt below and the program that verifies it | it approves no release |
| The component | its threat model and ASVS map (§24.5), its fail-closed suite, its locks, its SBOM and the receipt it publishes | it supplies no policy, configuration or executable that judges it, and does not verify its own receipt |
| The executor | runs every check on one exact revision and writes the receipt | it decides nothing: the verdict it states is compared, never trusted |
| The owner | approves the policy, the configuration and the executor, each by its SHA-256; chooses where the run happens; verifies the receipt | the owner accepts no verdict that was not recomputed |

**The executor can be replaced.** KaririCode Devkit is the reference executor and has no authority over a release. To obtain its evidence, a component never waits for a release, a branch or a pull request of an executor, or of any repository but its own. The owner admits another executor, or another version of one, by its version and SHA-256, once two things are shown. On a candidate that an admitted executor passed and on one that it failed, the new one reports the same decision and the same blocking findings. Its receipts are refused when a check was left out, when they name another revision and when a byte changed. A rule engine is admitted on its own (§24.2).

**Where it runs.** The candidate cannot change the place that judges it: a machine of the owner, a workflow of another repository, or a workflow that runs from the protected default branch and follows §32.1. The run starts from a clean checkout of the exact revision and writes outside that checkout. The fail-closed suite is the candidate's own code, so it runs after every other check and cannot write to the receipt. A run that the candidate's own branch defines is a useful check before review, and never a receipt.

**The receipt** is one directory, enough for another machine to decide without running a check again:

| File | Holds |
| --- | --- |
| `target.txt` | the line `repository=OWNER/NAME` |
| `source.txt` | the lines `revision=`, `tree=` and `source_sha256=`; the last is the SHA-256 of `git archive --format=tar` of the revision |
| `locks.sha256` | the SHA-256 of `composer.lock`, of `devkit.lock` and, when the run installed the toolchain, of `.kcode/composer.lock`, as `sha256sum` writes them |
| `security-config.json`, `security-policy.json` | the configuration and the policy the owner approved, byte for byte |
| `security-evidence.json` | the evidence document, below |
| `security-scan.exit`, `secret-scan.exit`, `secret-selftest.exit`, `fail-closed.exit` | the exit status of each run (§24.1), as one number |
| `fail-closed.log` | the output of the fail-closed suite, whose summary shows that at least one test ran |
| `SHA256SUMS` | the SHA-256 of every other file, as `sha256sum` writes them; the owner takes the digest of this file from the run, apart from the directory (§24.4) |

**The evidence document** has version 1.0, which KaririCode Devkit introduced and this specification owns from now on. It is one JSON object without whitespace between its parts, its fields in the order given, non-ASCII characters escaped and slashes not, so the same facts always give the same bytes:

| Field | Holds | Rule |
| --- | --- | --- |
| `context` | the version of the document, the revision, the SHA-256 of the source, whether the tree was dirty, the id of the run, and the SHA-256 of the configuration and of the policy in their normalized form | equals what the verifier measured, the id of the run aside; a dirty tree is refused |
| `scope` | the SHA-256 of the context | every report carries it |
| `reports` | for each provider: its id, version, SHA-256, scope, status and findings (§24.4) | each required provider appears once, with the approved version and SHA-256, and its status is `complete` |
| `decision` | whether the run passed, and each reason against it | equals what the verifier computes |

**The decision.** `tools/verify_security_receipt.py` of this specification decides, and states the grammar of every field. It takes the digests of `SHA256SUMS`, of the configuration and of the policy from its caller, measures the candidate in a checkout its caller made, applies §24.1 to §24.3 to the recorded reports, and ends `passed`, `failed` or `incomplete`. A receipt that states another verdict than the recomputed one is `incomplete`. Another verifier conforms when it gives the same result on every case of `tools/test_security_receipt.py`: passed, failed, incomplete, stale and tampered.

**How long a receipt holds.** The verifier decides on the revision that the receipt names. The decision also holds for a merge commit with the tree it states, because both contain the same files. For another tree, lock, policy or configuration, which pins the executables, the receipt is stale, and that is `incomplete`. An exact receipt is reused as it is: a new release of an executor or of this specification asks for no second run, unless it changes a rule of §24.1 to §24.3. Advisories are published after a run, so the CI of the released revision still audits both locks (§32.1).

**What a release publishes.** The receipt, next to the SBOM (§32.2), and a note that names the executor with its version and SHA-256, the release of this specification whose verifier decided, the SHA-256 of `SHA256SUMS`, and the merge commit when the candidate was another revision.

---

---

*KaririCode Specification **V4.12.0** — ARFA 1.3. Module: Part IV — Security. Part of the KaririCode Specification V4.12.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
