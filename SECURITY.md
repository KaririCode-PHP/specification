# Security Policy

This repository holds a **specification**, not running software, so it has no runtime attack surface of its own. Two things still matter:

## 1. Reporting a flaw in the security guidance

If you believe a rule in [`spec/04-Security.md`](spec/04-Security.md) (§20–§24) is **wrong or dangerous** — e.g. it would weaken a component that follows it, contradicts OWASP ASVS 5.0 / Top 10:2025, or fails open where it should fail closed — please report it privately rather than opening a public issue:

- Email **walmir.silva@kariricode.org** with subject `KaririCode Spec security`.
- Include the section (`§N`), the concern, and a concrete scenario.

You will get an acknowledgement, and an accepted report becomes a tracked **erratum** (`E-0NN`).

## 2. The standard the ecosystem is held to

Components built on KaririCode are expected to meet:

- **OWASP ASVS 5.0** — Level 1 minimum; Level 2 for components handling sensitive data (Authenticator, Authorization, Database, ORM, NoSQL, HTTP, Tenancy); Level 3 for cryptographic / multi-tenant-isolation components.
- **OWASP Top 10:2025** — each category mapped to a control in §21.
- **Fail closed** — every error on a security path resolves to the safe state (§8.3).
- **No unbenchmarked crypto** — core PHP primitives only (`sodium`, `openssl`, `password_hash` Argon2id, `random_bytes`); never roll your own (§20.4).

Vulnerabilities in a **specific KaririCode component** should be reported to that component's repository, not here.
