# PHP-first for proposal tooling

Use PHP CLI for new experiment runners, PHP-facing fixtures, CI checks,
CSV/JSON reports and build tools unless a concrete requirement makes another
language materially better. Use the same pinned PHP version as the experiment.
Keep dependencies in the lab or CI, out of the framework runtime.

An exception needs a named technical reason, not just a historical choice:
for example, an independently implemented reference model used as an oracle,
or a specialized library with no practical PHP equivalent. Record the tool,
its purpose, its dependencies and the test it enables. The exception does not
authorize moving business rules or routine automation out of PHP. Redis Lua
that must execute atomically on the server is not replaced with client calls.

## Inventory and migration order

Before this migration there were 29 tracked Python files in this repository:
26 under this proposal and three under `tools/`. FL-14/14B no longer uses Python, and the FL-12B and persistence CSV
reports now run in PHP. All raw measurements are unchanged. The remaining
24 Python files belong to other jobs or tools. This inventory is for the Specification repository, not every
KaririCode component.

| Next candidates | What to preserve |
| --- | --- |
| CSV reports in properties and signatures | Replay the existing CSV corpus and compare output and validation errors. |
| FL-13 broker and protocol tests; operation and interaction harnesses | Preserve deterministic delivery, transaction and concurrency scenarios; use disposable services. |
| Compiler and compiled fixture builders, QA and manifest tools | Compare generated artifacts byte-for-byte and verify every existing control before removing the old runner. |
| Semantic and lifecycle reference models; study and statistical tooling | Review independence or method requirements first. Keep a non-PHP tool only when it earns a documented exception. |

Migrate one group at a time. Switch the documented command and CI in the
same change, retain results and negative controls, then remove the redundant
implementation. Do not change performance thresholds or claim that a language
port improves the measured runtime.
