---
name: Erratum (correction)
about: Report a contradiction, inaccuracy, ambiguity, or a rule disproved by real code
title: "[Erratum] §N — <short title>"
labels: ["erratum"]
---

## Section

Which section(s)? e.g. `§8.2`, `§16.3`. (Numbers are global; see `spec/00-README.md`.)

## Severity

CRITICAL / HIGH / MEDIUM / LOW

## Problem

What is wrong — the contradiction, inaccuracy, or ambiguity. Quote the current text.

## Evidence (required)

Ground it. Prefer one of:

- a primary source from the literature map (§2), or
- the **actual behavior of a KaririCode component** (link the file / repo).

> Preference alone is not evidence. The strongest errata are grounded in real code.

## Proposed resolution

What the corrected text should say. If this changes an ARFA principle, say so — that is an architecture change, not a spec patch.

## Checklist

- [ ] This changes meaning (erratum), not just wording (use the clarification template otherwise).
- [ ] I can cite evidence above.
- [ ] I considered whether section numbers or cross-references are affected.
