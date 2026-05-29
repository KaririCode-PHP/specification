<!-- markdownlint-disable MD041 -->
<div align="center">

# KaririCode Specification

**The code-quality standard for the KaririCode Framework ecosystem.**

`Version 4.3.2` · `ARFA 1.3` · `PHP 8.4+` · `MIT`

[Read the spec →](spec/00-README.md) · [Changelog & Errata](spec/07-Changelog-and-Errata.md) · [Proof Checklist](spec/08-Proof-Checklist.md) · [Contributing](CONTRIBUTING.md)

</div>

---

## What this is

This repository is the **single normative reference** for how code is written across the KaririCode ecosystem (40+ PHP 8.4+ components). It defines the architecture (**ARFA 1.3** — Adaptive Reactive Flow Architecture), the type system, the error model, security, code-standardization, aesthetics, and the quality gate every component must pass.

It is **modular but single-versioned**: the standard is split into focused files under [`spec/`](spec/), and **every module carries the same version — `4.3.2`** — so there is only one number to remember. Section numbers (`§N`) are **global** across the whole specification; [`spec/00-README.md`](spec/00-README.md) maps each one to its module.

## Read it

| Module | Covers | Sections |
|---|---|---|
| [`spec/00-README.md`](spec/00-README.md) | Index · § → file map · how to cite | — |
| [`spec/01-Foundations.md`](spec/01-Foundations.md) | Philosophy, literature map, the five ARFA principles, conformance levels | §1–§4 |
| [`spec/02-Type-System-and-Domain-Modeling.md`](spec/02-Type-System-and-Domain-Modeling.md) | Type taxonomy, illegal states, aggregates, **error model**, **reconstitution**, enums, hooks, concurrency | §5–§12 |
| [`spec/03-Code-Standardization.md`](spec/03-Code-Standardization.md) | Complexity budgets, method design, connascence, naming, documentation, antipatterns, testing | §13–§19 |
| [`spec/04-Security.md`](spec/04-Security.md) | OWASP Top 10:2025 & ASVS 5.0 maps, controls, security gate | §20–§24 |
| [`spec/05-Aesthetics.md`](spec/05-Aesthetics.md) | Code & output aesthetics, UI design tokens (WCAG 2.2 AA) | §25–§27 |
| [`spec/06-Process-and-Governance.md`](spec/06-Process-and-Governance.md) | The 18 principles, quality gate, PHP 8.4+, ecosystem, versioning, migration | §28–§33 |
| [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md) | Every correction with method + resolution | E-001 … E-039 |
| [`spec/08-Proof-Checklist.md`](spec/08-Proof-Checklist.md) | Verification: what is proven vs. asserted | — |

## In one paragraph

KaririCode code follows **ARFA 1.3** (P1 immutable state · P2 reactive flow · P3 adaptive context · P4 protocol agnosticism · P5 continuous observability) at conformance **L1** (structural) or **L2** (reactive). Domain types are **DPO / Value Object / Entity**, with illegal states made unrepresentable. The **error model is a hybrid**: domain *Result objects* for expected outcomes, the `Contract\Exception\*` hierarchy for breaches / `NotFound` / infrastructure (fail-fast, paired with `canX()`), and security paths **fail closed**; the generic `Result<T,E>` monad is optional. Reconstitution uses the ORM **Data Mapper / Hydrator** (`newInstanceWithoutConstructor`, no re-validation). Coupling is governed by **connascence**, complexity by **budgets**, security by **OWASP ASVS 5.0 + Top 10:2025**, formatting by **PER Coding Style**, UI by **design tokens + WCAG 2.2 AA**. Quality is **verified, not asserted**.

## How to cite

Cite by version + global section: **"KaririCode Spec v4.3.2 §8.2"** (error model), **"v4.3.2 §9.2"** (reconstitution), errata as **"E-035"**. Machine-readable metadata is in [`CITATION.cff`](CITATION.cff).

## Using it in a component

Declare conformance in the component's `composer.json`:

```json
{
  "extra": {
    "kariricode": {
      "arfa":  { "version": "1.3", "level": 1 },
      "asvs":  { "version": "5.0", "level": 2 },
      "spec":  "4.3.2"
    }
  }
}
```

Then satisfy the **Quality Gate** (§29) and **Conformance test rules** (§29.2). New components must meet the current standard; existing ones migrate per §33.

## Versioning

The specification follows **Semantic Versioning**. ARFA (the architecture) and the Spec (this standard) version **independently**: ARFA bumps only when a principle is added/removed/redefined; the Spec bumps for normative content. ARFA is currently **1.3**; the Spec is **4.3.2**. Releases are git-tagged `v4.3.2`. Corrections are tracked as **errata** (`E-0NN`) and made binding in place, as PHP-FIG does for PSR errata.

## Self-validating

CI runs [`tools/verify.py`](tools/verify.py) on every push: it checks that every module carries the version stamp, that §1–§33 are contiguous, that cross-references resolve, that code fences balance, and that the spec's own examples obey its antipattern bans. Run it locally:

```bash
python3 tools/verify.py
```

## Contributing

Corrections and clarifications are welcome via the [erratum](.github/ISSUE_TEMPLATE/erratum.md) and clarification issue templates. See [CONTRIBUTING.md](CONTRIBUTING.md). Security matters: [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE) © 2025–2026 Walmir Silva.

> **Note:** repository URLs in this scaffold (e.g. `github.com/kariricode/specification`) are placeholders — adjust them to your actual org/repo after creating it.
