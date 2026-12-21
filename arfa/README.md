# ARFA 1.3: Adaptive Reactive Flow Architecture

ARFA is the architecture behind the KaririCode Framework: immutable payload states, composable pipelines, the Data Preparation Object, protocol abstraction, rule-based adaptive control and observability, with three conformance levels (Core, Reactive, Full). The [KaririCode Specification](../spec/00-README.md) defines how KaririCode code applies it (§3, §4).

| Field | Value |
| --- | --- |
| Document | [`ARFA-1.3-SPECIFICATION.md`](ARFA-1.3-SPECIFICATION.md) |
| Version | 1.3, Final Release, February 2026 |
| Supersedes | 1.2 (November 2025) |
| Editor | Walmir Silva |
| License | [Creative Commons Attribution 4.0 International](https://creativecommons.org/licenses/by/4.0/), as the document's own *Document Information* states; the rest of this repository is MIT |
| Read online | [arfa.kariricode.org](https://arfa.kariricode.org) (a reading of this text, in English and Portuguese) |

## PHP examples

Use the [current KaririCode attribute examples](php-examples.md) for the
user and notification DPOs alongside the original architecture text.

## This copy

The file is the final 1.3 text: the February 2026 rewrite with both review rounds applied (13 corrections, then 9), 1,808 lines, SHA-256 `b048bddb900a719b422057007f5d440aedbe632eed280409ebf2d09c4dae8114`. It was rebuilt by replaying, in order, the recorded edits of the session that produced it: every one of the 31 replacements matched its original text exactly once, and the intermediate sizes match those the session reported (1,704 lines; 1,775 lines and 8,539 words; 1,808 lines).

It is kept byte for byte as released. It is not reformatted to this repository's Markdown style and is excluded from markdownlint (`.markdownlint-cli2.jsonc`); `tools/verify.py` still checks that its code fences are balanced.

## Changes

ARFA versions the architecture and the KaririCode Specification versions how it is applied, independently (Spec §3.1). A change that adds, removes or redefines a principle or a conformance level is an ARFA change: it gets a new ARFA version and an entry in the document's revision history, not an edit in place. How ARFA's three levels map to the two levels of the Specification's §4 is an open decision, proposed for the Specification's errata in its next version.

## Integrity review

See the [proposed performance erratum](performance-erratum.md) and the
[separate policy discussion](integrity-rfc.md). Both leave 1.3 unchanged.

## Experimental verification

The [draft catalog](experimental-requirements.json) and its
[evidence crosswalk](experimental-evidence-crosswalk.md) are review material,
not changes to ARFA 1.3 or an admission decision.

Run `python3 tools/verify.py` to verify the source pin, unique requirement
IDs, and the exact Appendix D text, order and levels. This check does not
assign verifiers or establish that a requirement was observed.
