# KaririCode Specification V4.3.3 — Part IV — Security

> **KaririCode Specification V4.3.3 · ARFA 1.3** — §20–§24: Security Philosophy, OWASP Top 10:2025 & ASVS 5.0 maps, Controls, Security Gate. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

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
| **A02** | Security Misconfiguration | Secure defaults; Dotenv schema validation; no debug output in production (§23.6) |
| **A03** | **Software Supply Chain Failures** *(new)* | Zero runtime Composer deps (§20.4); committed `composer.lock`; SBOM; signed releases; pinned CI actions (§32) |
| **A04** | Cryptographic Failures | Core crypto only (§20.4); Argon2id; TLS-only; post-quantum awareness per ASVS 5.0 |
| **A05** | Injection (XSS, SQLi, command) | Parameterized queries (Database/ORM); context-aware encoding; no string-built queries or shell |
| **A06** | Insecure Design | Threat model per component; value objects exclude illegal states (§6); secure-by-design tenets (§20) |
| **A07** | Authentication Failures | Authenticator; NIST SP 800-63B-4-aligned password rules; rate limiting; secure session/token handling |
| **A08** | Software or Data Integrity Failures | Signed artifacts; integrity checks on deserialization; no unsafe `unserialize()` of untrusted data |
| **A09** | Security Logging & Alerting Failures | Observability: structured security events, correlation IDs, alerting hooks, **PII redaction** |
| **A10** | **Mishandling of Exceptional Conditions** *(new)* | Domain Result objects + fail-closed (§8.1–8.3); structured exception hierarchy (§8.4); no fail-open `catch`; no stack traces to users |

## 22. OWASP ASVS 5.0 Alignment

The baseline is the OWASP Application Security Verification Standard 5.0 (released May 2025): roughly 350 requirements across 17 chapters, with three verification levels. KaririCode targets:

| ASVS Level | Meaning | KaririCode requirement |
| --- | --- | --- |
| **L1** | Baseline, broadly applicable | **Minimum** for every component |
| **L2** | Apps handling sensitive data (recommended default) | **Required** for Authenticator, Authorization, Database, ORM, NoSQL, HTTP, Tenancy |
| **L3** | Critical/high-assurance | Target for multi-tenant isolation and cryptographic components |

ASVS 5.0 modernizations adopted: password rules aligned to NIST SP 800-63; updated cryptography guidance with post-quantum considerations; the dedicated web-frontend-security chapter; and the self-contained-tokens chapter for JWT-style credentials. Each component records its verified ASVS level in `composer.json` (§4) and lists satisfied requirement IDs (e.g., `1.2.x` Injection Prevention) in its security doc.

## 23. Concrete Controls

- **23.1 Injection (A05).** Parameterized statements everywhere; the query builder forbids raw interpolation. Shell execution prohibited; where unavoidable, arguments via `escapeshellarg()`, never concatenated.
- **23.2 Access control (A01).** Deny-by-default. Every protected action passes an explicit `authorize()` whose error path denies (§8.3). Outbound URLs validated against an allow-list (SSRF).
- **23.3 Crypto (A04).** Argon2id passwords; libsodium for symmetric/auth; `random_bytes()` tokens; constant-time comparison (`hash_equals`). No `md5`/`sha1`/`mt_rand` for security.
- **23.4 Integrity (A08).** No `unserialize()` of untrusted input; prefer signed JSON or `igbinary` with HMAC; verify artifact signatures on load.
- **23.5 Secrets (A03/A04).** Dotenv loads secrets from the environment with schema validation; secrets typed and never logged; CI fails on detected leakage.
- **23.6 Configuration & errors (A02/A10).** Production error handler returns a generic message + correlation ID to the user and full diagnostics only to telemetry. Debug mode cannot be enabled in production builds.
- **23.7 Logging & telemetry (A09).** Structured, correlated security events; PII/secrets redacted by a mandatory processor; alerting thresholds per security-event class.

## 24. Security Conformance Gate

A component does not ship unless: its declared **ASVS level** requirements are documented and tested; a **threat-model** note exists (Insecure-Design control); the **supply-chain** checklist passes (`composer.lock` committed, SBOM generated, any deps pinned, release signed); the **fail-closed** suite passes (inject faults into security paths; assert deny/reject); and **secret-scanning** is clean.

---

---

*KaririCode Specification **V4.3.3** — ARFA 1.3. Module: Part IV — Security. Part of the KaririCode Specification V4.3.3; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
