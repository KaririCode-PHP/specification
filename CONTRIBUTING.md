# Contributing to the KaririCode Specification

Thank you for helping keep the standard precise. This is a **normative specification**, so changes are deliberate and tracked.

## The two kinds of change

1. **Erratum (`E-0NN`)** — a correction: a contradiction, an inaccuracy, an ambiguity, or a rule that the ecosystem's real code disproves. Errata are how the spec evolves; every change in [`spec/07-Changelog-and-Errata.md`](spec/07-Changelog-and-Errata.md) began as one.
2. **Clarification** — a question or a request to make existing intent clearer, without changing meaning.

Open the matching **issue template** first. Discussion happens on the issue before a pull request.

## Principles for any proposed change

- **Ground it.** Prefer evidence — a primary source in the literature map (§2) or, better, the *actual* behavior of a KaririCode component — over preference. The strongest errata (e.g. E-032, E-033) were grounded in real code.
- **Verify, don't assert.** If a claim can be checked, check it. Unbenchmarked numbers and untestable absolutes are rejected (see E-006, E-037).
- **No principle drift.** ARFA's five principles are stable. A change that adds/removes/redefines a principle is an *architecture* change (ARFA minor/major), not a spec patch — flag it as such.
- **Keep section numbers global.** `§N` numbering is global across modules; do not renumber casually — cross-references depend on it.
- **One version.** Every module must carry the current version stamp. CI enforces this.

## Workflow

1. Open an **erratum** or **clarification** issue.
2. Once accepted, submit a PR that:
   - edits the relevant `spec/` module(s);
   - adds a numbered entry to `spec/07-Changelog-and-Errata.md` (next `E-0NN`), with **Problem → Resolution**;
   - bumps `VERSION`, the module headers/footers, `CITATION.cff`, and `CHANGELOG.md` per the rule below;
   - passes CI (`python3 tools/verify.py`).
3. A maintainer reviews against the principles above and merges.

## Versioning rule (SemVer)

- **Patch** (`4.3.x`) — corrections/clarifications only; no new normative sections (e.g. V4.3.1, V4.3.2).
- **Minor** (`4.x.0`) — additive normative content, backward compatible (e.g. new section, new control).
- **Major** (`x.0.0`) — incompatible change to existing requirements.
- **ARFA** versions independently and only on principle/architecture change; record it in §3.1.

Tag releases `vMAJOR.MINOR.PATCH` (e.g. `v4.3.2`).

## Style

- Markdown, wrapped sensibly; prose over bullet-walls.
- Code examples are **PHP 8.4+** and must obey the spec's own antipatterns (§18) — CI dogfoods this.
- Formatting floor for any shipped PHP config is **PER Coding Style**.

## Running checks locally

```bash
python3 tools/verify.py        # structure, version stamps, cross-refs, fences, dogfooding
```

By contributing you agree your work is licensed under the repository's [MIT License](LICENSE).
