# Security Policy

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

This repository holds a **specification**, not running software, so it has no runtime attack surface of its own. Two things still matter.

## 1. Reporting a flaw in the security guidance

If you believe a rule in [`spec/04-Security.md`](spec/04-Security.md) (§20–§24) or in the supply-chain rules of §32.1–§32.2 is **wrong or dangerous** (it would weaken a component that follows it, contradicts OWASP ASVS 5.0 or Top 10:2025, or fails open where it should fail closed), report it privately rather than in a public issue:

- Use GitHub's **private vulnerability reporting** (the repository's *Security* tab) when it is enabled, or
- email <security@kariricode.org> with the subject `KaririCode Spec security`.

Include the section (`§N`), the concern, and a concrete scenario. The objectives in §24.6 are acknowledgement within 7 calendar days and initial triage within 14. They are targets, not service guarantees. An accepted report becomes a tracked **erratum** (`E-NNN`).

## 2. The standard the ecosystem is held to

Components built on KaririCode are expected to meet:

- **OWASP ASVS 5.0**: Level 1 minimum; Level 2 for components that handle sensitive data (Authenticator, Authorization, Database, ORM, NoSQL, HTTP, Tenancy); Level 3 for cryptographic and multi-tenant-isolation components.
- **OWASP Top 10:2025**: each category mapped to a control in §21.
- **Fail closed**: every error on a security path resolves to the safe state (§8.3), and a security check that did not complete never passes (§24.1).
- **Hardened CI and verifiable releases**: SHA-pinned actions, read-only tokens, checksums and verified build provenance (§32.1, §32.2).
- **No home-grown crypto**: core PHP primitives only (`sodium_*`, `openssl_*`, `password_hash()` with Argon2id, `random_bytes()`); never roll your own (§20.4).

Vulnerabilities in a **specific KaririCode component** belong in that component's repository, not here.
