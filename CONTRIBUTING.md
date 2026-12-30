# Contributing to the KaririCode Specification

Thank you for helping keep the standard precise. This is a **normative specification**, so changes are deliberate and tracked.

## The two kinds of change

1. **Erratum (`E-NNN`)**: a correction. A contradiction, an inaccuracy, an ambiguity, or a rule that real code or a real compiler disproves. Errata are how the spec evolves; every change in [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md) began as one.
2. **Clarification**: a question, or a request to make existing intent clearer without changing meaning.

Open the matching **issue template** first. Discussion happens on the issue before a pull request.

## Principles for any proposed change

- **Ground it.** Prefer evidence (a primary source from the literature map, §2, or the *actual* behavior of a KaririCode component) over preference. The strongest errata were grounded in real code or a real compiler (E-032, E-033, E-040).
- **Verify, don't assert.** If a claim can be checked, check it. PHP examples must compile on PHP 8.4 and 8.5; unbenchmarked numbers are rejected (E-006, E-037).
- **No principle drift.** ARFA's five principles are stable. A change that adds, removes or redefines a principle is an *architecture* change (ARFA minor or major), not a spec patch; flag it as such.
- **Keep section numbers global.** `§N` numbering is global across modules; do not renumber casually, because cross-references depend on it. `§` is reserved for this specification: cite external documents as "PER-CS 3.1, section 2.3".
- **One version.** Every module carries the current version in its header and footer. CI enforces this.

## Workflow

1. Open an **erratum** or **clarification** issue.
2. Once accepted, submit a pull request that:
   - edits the relevant `spec/` module(s);
   - adds the next `E-NNN` entry to `spec/07-Changelog-and-Errata.md`, written as **Problem → Resolution**;
   - bumps `VERSION`, the module headers and footers, `CITATION.cff`, `CHANGELOG.md` and the `"spec"` keys, per the rule below;
   - rewrites `manifest.json` with `python3 tools/manifest.py`;
   - passes the local checks below.
3. A maintainer reviews against the principles above and merges.

## Local checks

These are the same checks CI runs (Python ≥ 3.9; PHP ≥ 8.4 for the second):

```bash
python3 tools/verify.py            # versions, sections, § and E-NNN refs, fences, dogfooding
python3 tools/test_portal_profile.py # portal profile extraction and negative controls
python3 tools/test_asvs_minimums.py # ASVS minima extraction and negative controls
python3 tools/test_cognitive_reference.py # cognitive reference extraction
python3 tools/test_contract_retirement.py # closed Contract 3.0 retirement
python3 tools/test_security_receipt.py # security receipt verifier (§24.7), needs git
python3 tools/php_snippets.py      # every PHP example compiles, links and loads
npx markdownlint-cli2@0.23.2 "**/*.md"
```

Use `PHP_BINARY=/path/to/php python3 tools/php_snippets.py` to test another PHP version.

## Versioning rule (SemVer)

- **Patch** (`4.3.x`): corrections and clarifications only; no new normative sections (for example V4.3.1, V4.3.2, V4.3.3).
- **Minor** (`4.x.0`): additive normative content, backward compatible (a new section, a new control; for example V4.4.0).
- **Major** (`x.0.0`): an incompatible change to existing requirements.
- **ARFA** versions independently and only on principle or architecture change; record it in §3.1.

## Releasing

Releases are **signed** tags, as §32.2 requires:

```bash
git tag -s v4.4.0 -m "KaririCode Specification v4.4.0 (ARFA 1.3)"
git push origin v4.4.0
```

The `release` workflow then checks that GitHub verified the tag's signature and that it names `VERSION`, runs `tools/verify.py`, and publishes a GitHub Release with the package, `manifest.json` and `SHA256SUMS`, attested with build provenance.

CI actions are pinned to full commit SHAs; Dependabot (`.github/dependabot.yml`) proposes SHA updates weekly, after a seven-day cooldown.

## Style

- Markdown, wrapped sensibly; prose over walls of bullets.
- Code examples are **PHP 8.4+**, obey the spec's own antipatterns (§18) and **PER Coding Style 3.1**. CI dogfoods both.

By contributing you agree that your work is licensed under the repository's [MIT License](LICENSE).
