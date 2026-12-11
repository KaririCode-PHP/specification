# KaririCode Specification V4.4.0 — Part V — Aesthetics

> **KaririCode Specification V4.4.0 · ARFA 1.3** — §25–§27: Code Aesthetics, Output Aesthetics, UI Design Tokens. Section numbers (§) are global across the whole specification; the index `00-README.md` maps every § to its module. Errata (E-0NN) live in `07-Changelog-and-Errata.md`.

---

## 25. Code Aesthetics

Beauty = **low cognitive load + high visual rhythm** — measurable, not subjective.

- **Vertical rhythm.** Group related statements; separate phases with one blank line. One idea per code paragraph.
- **Horizontal calm.** Soft line length ≤ 100, tighter than the 120-column soft limit of PER-CS 3.1, and **no hard limit** (PER-CS 3.1, section 2.3, forbids one; E-046). Long fluent chains break one call per line, each indented once (PER-CS 3.1, section 4.7).
- **Alignment for scanning.** In data-definition blocks (match arms, array literals, attribute lists), align values so columns read top-to-bottom.
- **Guard-clause silhouette.** Happy path down the left margin, un-indented; error handling in early returns.
- **No dead weight.** No commented-out code, no unused imports, no `TODO` without a tracking reference (reinforces §17).
- **Consistent member order:** constants → properties → constructor → named constructors → public API → protected → private. Predictability is an aesthetic.
- **Formatting floor:** **PER Coding Style 3.1** (the PHP-FIG successor to PSR-12, covering `match`, enums, attributes, and other PHP 8+ features). Aesthetics are what you add *above* the floor.

```php
public function confirm(Clock $clock): void
{
    // Guard breach is a caller bug → fail fast (§8.5); the rhythm below is the point.
    if (!$this->canConfirm()) {
        throw new InvalidOrderState('Only draft orders can be confirmed.');
    }

    $this->status      = OrderStatus::Confirmed;
    $this->confirmedAt = $clock->now();
    $this->record(new OrderConfirmed($this->id, $this->confirmedAt));
}
```

## 26. Output Aesthetics (CLI, Errors, Generated Artifacts)

- **CLI.** Aligned columns; restrained semantic color (green=success, red=error, yellow=warning, dim=secondary); progress for long operations; quiet by default, verbose on request; respects `NO_COLOR`.
- **Error messages.** Three parts — *what* failed, *why*, *what to do next* — plus a correlation ID. Never a raw stack trace to an end user (A10:2025). Tone: precise and blameless.
- **Generated docs.** Consistent heading hierarchy, an example near the top, tables for option/parameter reference, scannable structure over walls of prose.
- **Machine-readable output and exit status (E-059).** A command that checks something offers `--json`: one JSON document on standard output, diagnostics on standard error. Exit status 0 means the check ran and passed, 1 that it ran and found something, 2 that it could not complete (invalid input, a missing tool, a timeout, partial output). A check that did not run never exits 0 (§24.1).

## 27. UI Design Tokens (components that render UI)

Styling is driven by **tokens**, never ad-hoc values.

| Token group | Rule |
| --- | --- |
| **Spacing** | One scale (4·*n*): 4, 8, 12, 16, 24, 32, 48. No arbitrary pixels. |
| **Typography** | A modular type scale; ≤ 2 families; line-height ≥ 1.5 for body. |
| **Color** | Semantic roles (`surface`, `on-surface`, `primary`, `danger`, …) defined once; never raw hex at the call site. |
| **Radius / elevation** | A small fixed set; consistent across components. |
| **Motion** | Short, purposeful (≤ 200 ms); honor `prefers-reduced-motion`. |

**Accessibility is a hard requirement (WCAG 2.2 AA):** text contrast ≥ 4.5:1 (≥ 3:1 large); full keyboard operability; visible focus states; semantic HTML, ARIA only where semantics fall short; never color as the sole signal. This also meets the ASVS 5.0 web-frontend-security expectations for safe, predictable UI behavior.

---

---

*KaririCode Specification **V4.4.0** — ARFA 1.3. Module: Part V — Aesthetics. Part of the KaririCode Specification V4.4.0; index: `00-README.md`.*
*© 2025–2026 Walmir Silva. MIT. Security: OWASP ASVS 5.0 · Top 10:2025 · NIST SP 800-63-4. Formatting: PER Coding Style 3.1.*
