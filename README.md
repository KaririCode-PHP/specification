<!-- markdownlint-disable MD041 -->
<div align="center">

# KaririCode Specification

**The code-quality standard for the KaririCode Framework ecosystem.**

`Version 4.12.0` · `ARFA 1.3` · `PHP 8.4+` · `MIT`

[Read the spec →](spec/00-README.md) · [Read online](https://spec.kariricode.org) · [Changelog & Errata](spec/07-Changelog-and-Errata.md) · [Proof Checklist](spec/08-Proof-Checklist.md) · [Contributing](CONTRIBUTING.md)

</div>

---

## What this is

This repository is the **single normative reference** for how code is written across the KaririCode ecosystem (40+ PHP 8.4+ components). It holds the architecture (**ARFA 1.3**, Adaptive Reactive Flow Architecture, in [`arfa/`](arfa/)) and the standard that applies it, including governed documentation portals: the type system, the error model, security, code standardization, aesthetics, and the quality gate every component must pass.

It is **modular but single-versioned**: the standard is split into focused files under [`spec/`](spec/), and **every module carries the same version, `4.12.0`**, so there is only one number to remember. Section numbers (`§N`) are **global** across the whole specification; [`spec/00-README.md`](spec/00-README.md) maps each one to its module.

The [fluent composition experiment](proposals/fluency/README.md) contains proposed decisions and reproducible evidence. It is outside the released standard.

## Read it

| Module | Covers | Sections |
| --- | --- | --- |
| [`spec/00-README.md`](spec/00-README.md) | Index · § → file map · how to cite | — |
| [`spec/01-Foundations.md`](spec/01-Foundations.md) | Philosophy, literature map, the five ARFA principles, conformance levels | §1–§4 |
| [`spec/02-Type-System-and-Domain-Modeling.md`](spec/02-Type-System-and-Domain-Modeling.md) | Type taxonomy, illegal states, aggregates, **error model**, **reconstitution**, enums, hooks, concurrency | §5–§12 |
| [`spec/03-Code-Standardization.md`](spec/03-Code-Standardization.md) | Complexity budgets, algorithmic cost, measured performance and hot paths, method design, connascence, naming, the documentation standard, antipatterns, testing | §13–§19 |
| [`spec/04-Security.md`](spec/04-Security.md) | OWASP Top 10:2025 & ASVS 5.0 maps, controls, fail-closed security gate, `SECURITY.md`, vulnerability handling, who runs and who decides the gate | §20–§24 |
| [`spec/05-Aesthetics.md`](spec/05-Aesthetics.md) | Code & output aesthetics, UI design tokens (WCAG 2.2 AA) | §25–§27 |
| [`spec/06-Process-and-Governance.md`](spec/06-Process-and-Governance.md) | The 18 principles, quality gate and record, PHP 8.4+, ecosystem, versioning, CI hardening, release integrity, the compatibility promise, migration | §28–§33 |
| [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md) | Every correction with method + resolution | E-001 … E-103 |
| [`spec/08-Proof-Checklist.md`](spec/08-Proof-Checklist.md) | Verification: what is proven, with which tool | — |

## Specifications in this repository

| Specification | Defines | Version | Path | License |
| --- | --- | --- | --- | --- |
| **ARFA**, Adaptive Reactive Flow Architecture | The architecture: principles P1–P5, formal model, DPO, protocol abstraction, adaptive control, conformance levels | 1.3 (February 2026) | [`arfa/`](arfa/) | CC BY 4.0 |
| **KaririCode Specification** | How KaririCode code applies ARFA: types, errors, security, code standards, quality gate | see the badge above | [`spec/`](spec/) | MIT |

The two version independently (§3.1). The specifications of single packages (the `SPEC-*.md` of each component and of KaririCode Devkit) stay in their own repositories.

## In one paragraph

KaririCode code follows **ARFA 1.3** (P1 immutable state · P2 reactive flow · P3 metric-driven adaptive control · P4 protocol independence · P5 continuous observability) at conformance level **1 Core**, **2 Reactive** or **3 Full**. Domain types are **DPO / Value Object / Entity**, with illegal states made unrepresentable; value objects are `final readonly class`es whose derived values are query methods, because PHP forbids hooks on readonly properties. The **error model is a hybrid**: domain *Result objects* for expected outcomes, the `Contract\Exception\*` hierarchy for breaches / `NotFound` / infrastructure (fail-fast, paired with `canX()`), each failure **one final class** built by named constructors whose text states the rule, in the **family of whoever can fix it**, and security paths **fail closed**. Reconstitution uses the ORM **Data Mapper / Hydrator** (`newInstanceWithoutConstructor()` + `setRawValue()`, no re-validation). Coupling is governed by **connascence**, complexity by **budgets**, which only a loop a benchmark measures may trade for speed, names by **concept and grammar**, algorithmic cost by **rules a measurement proves**, performance by **instruction counts against a reviewed baseline** and speed by **times compared within one run**, security by **OWASP ASVS 5.0 + Top 10:2025 + NIST SP 800-63-4**, formatting by **PER Coding Style 3.1**, UI by **design tokens + WCAG 2.2 AA**. Quality is **verified, not asserted**: the gate runs through **KaririCode Devkit** with a pinned toolchain, the security gate **fails closed** (a check that did not complete never passes), and CI and releases are hardened.

## How to cite

Cite by version + global section: **"KaririCode Spec v4.12.0 §8.2"** (error model), **"v4.12.0 §9.2"** (reconstitution), errata as **"E-054"**. Machine-readable metadata is in [`CITATION.cff`](CITATION.cff).

## Using it in a component

Declare conformance in the component's `composer.json` (§4):

```json
{
  "extra": {
    "kariricode": {
      "arfa": { "version": "1.3", "level": 1 },
      "asvs": { "version": "5.0", "level": 2 },
      "spec": "4.12.0"
    }
  }
}
```

`arfa` and `asvs` are required by gate G4 (§29.3); `spec` is recommended. Then satisfy the **Quality Gate** (§29), run through KaririCode Devkit (`kcode`), the **Conformance test rules** (§29.2) and the **Security Gate** (§24). New components meet the current standard; existing ones migrate per §33.

## Versioning

The specification follows **Semantic Versioning**. ARFA (the architecture) and the Spec (this standard) version **independently**: ARFA bumps only when a principle is added, removed or redefined; the Spec bumps for normative content. ARFA is **1.3**; the Spec is **4.12.0**. Releases are **signed** git tags (`git tag -s v4.12.0`), as §32.2 requires. Corrections are tracked as **errata** (`E-NNN`) and made binding in place, as PHP-FIG does for PSR errata.

## Verified on every push

CI ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) runs three jobs, with every action pinned to a full commit SHA:

1. **`verify`** runs [`tools/verify.py`](tools/verify.py): version consistency across all files, contiguous sections, every `§` and `E-NNN` reference, balanced fences, dogfooding (the spec's PHP obeys its own antipattern bans), and that `manifest.json` matches the text. It then runs the tests beside it, among them those of the program that decides the security gate.
2. **`php-examples`** runs [`tools/php_snippets.py`](tools/php_snippets.py) on PHP 8.4 and 8.5: every PHP example in the spec must compile, link and load without a single warning.
3. **`markdown`** lints every Markdown file with markdownlint.

Run them locally (Python ≥ 3.9; PHP ≥ 8.4 for `php_snippets.py`):

```bash
python3 tools/manifest.py   # after editing the text: rewrites manifest.json
python3 tools/verify.py
python3 tools/test_security_receipt.py
python3 tools/php_snippets.py
npx markdownlint-cli2@0.23.2 "**/*.md"
```

## For tools: the manifest and releases

[`manifest.json`](manifest.json) carries what tools need: the version and status of ARFA and of the Spec, every document with its SHA-256, and the rules read from the text (ARFA principles and levels, the §13 budgets, the §29.1 criteria, the §24 policy and the files of a security receipt, the `extra.kariricode` declarations). `tools/manifest.py` writes it from the text and `tools/verify.py` fails when it is stale, so it cannot drift from the prose.

[`tools/verify_security_receipt.py`](tools/verify_security_receipt.py) decides gate G6 of a component from the receipt of one exact revision (§24.7), whatever tool ran the checks. It needs Python and git, and ends 0 (passed), 1 (failed) or 2 (incomplete).

A signed tag `vX.Y.Z` runs [`release.yml`](.github/workflows/release.yml): it checks that GitHub verified the signature, builds the package, attests it with build provenance and publishes a GitHub Release with the package, `manifest.json` and `SHA256SUMS`. The sites (KaririCode-PHP/documentation) and KaririCode Devkit read the specifications from this repository, pinned by revision and hash, instead of keeping copies.

## Contributing

Corrections and clarifications are welcome through the [erratum](.github/ISSUE_TEMPLATE/erratum.md) and clarification issue templates. See [CONTRIBUTING.md](CONTRIBUTING.md). Security matters: [SECURITY.md](SECURITY.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework, except the ARFA 1.3 text in [`arfa/`](arfa/), which its own document licenses under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).
