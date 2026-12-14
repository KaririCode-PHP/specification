# F-01 · Human and agent study protocol

H9 and H10 are open. Freeze the tasks, hidden tests, environment, scoring
script and exclusion rules in a dated commit before recruiting. Run a pilot
outside the analysis and estimate required power from paired variability.
The 40-pair screen is exploratory. Confirm on a separately powered sample
before making population claims.

## Assignment

Recruit 40 consenting PHP practitioners. Balance experience across random
slots 0–39. Separately run 40 matched agent pairs with fixed model snapshot,
sampling settings, context budget, tools, hardware and independent sessions.
Record the allocation seed before collection. Supply identical business
requirements, IDE, local docs and test access. Reset the workspace between
periods. No solution examples or prior conversation. Report order effects.

For period p in {1,2} select explicit or typed by (slot + p − 1) modulo 2.
Select quote or freight by (floor(slot / 2) + p − 1) modulo 2.
Index from zero. Each of the four sequences occurs ten times.

## Tasks and oracle

Supply the same prepared quantity and full retention. Require three named
steps, structured rejection before stages and identical HTTP and CLI output.
Accept trimmed decimal strings 1–99 only. Test every quantity, zero,
leading zero, null, empty string, array and 100. Confirm version 4,
intact history and no cross-tenant metadata. Reveal the change request
after the first passing submission. Include both phases in elapsed time.

- Quote uses price, discount and total. Charge 1250 cents per unit and
  subtract 500 at 8 units or more. Change the threshold to 9.
- Freight uses weight, rebate and total. Charge 750 cents per unit and
  subtract 300 at 6 units or more. Change the threshold to 7.

Require integer cents, the assigned API, clean maximum-level analysis and
all hidden tests. Two reviewers independently classify assistance, invented
symbols and critical violations. Resolve disagreements before scoring.
External hints count as assistance. Count distinct nonexistent API symbols
per submitted solution. Bypassed validation, leaked data or unintended
writes are critical. Collect reasoning about errors separately from scores.

## Scoring

Run `python3 lab/study.py < cohort.csv` once per cohort with this header.

```csv
cohort,slot,period,task,api,seconds,correct,assisted,invented,critical
```

Use human or agent, quote or freight, explicit or typed. Flags are 0 or 1.
Measure wall seconds from prompt to final submission. Retain abandonments
as incorrect at 900 seconds. Cap failures, assistance and overruns at 900.
Report all paired outcomes and agent token costs. Never pool cohorts.

Require ≥32 unassisted correct typed completions and at least as many as
explicit, no increase in invented symbols and zero critical typed events.
Require median paired time change ≤−15%, upper 97.5th percentile below
zero over 10,000 stratified paired bootstrap replicates (seed 4601) and
no sequence with positive median change. Failure or missing evidence blocks
promotion. Synthetic controls exercise only the scorer.

Keep consent records separate. Publish aggregates without identifiers.
Restrict raw submissions to reviewers and delete within 30 days of review.
