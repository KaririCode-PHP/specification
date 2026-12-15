# Competitive performance protocol for ADR-012

Proposed admission criteria. A candidate needs fresh matched evidence
against the previous release and relevant competitors. The historical
replay checks the measurement tool only. It cannot approve a new version.

## Historical reference

[KC-28I](https://github.com/KaririCode-PHP/examples/tree/9fb03265a75c7a73cf6811682a6359e2c9108646/results/kc28i)
used a closed-loop HTTP/1.1 mix of eleven cases with PostgreSQL, a serial
dispatcher and colocated clients. Five hosted runners per load. Each row
below gives the median of within-run percentage differences relative to
the named peer. Higher rate and lower latency, memory and CPU are better.
CPU per response is estimated from server CPU percent divided by rate.
End RSS does not measure peak memory or leaks. The separate runtime quote
rows have no matched competitor and are excluded.

| Clients | Peer | Responses/s | p95 | p99 | End RSS | CPU/response |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | Laravel 12.77.0 | +48.78% | −19.58% | −20.56% | −9.60% | −50.48% |
| 1 | Symfony HttpKernel 7.4.26 | +19.75% | −8.00% | −8.25% | −0.11% | −30.23% |
| 16 | Laravel | +52.96% | −34.77% | −33.60% | −9.76% | −52.16% |
| 16 | Symfony HttpKernel | +22.11% | −18.58% | −17.16% | −0.53% | −31.31% |
| 64 | Laravel | +61.05% | −34.60% | −37.98% | −9.50% | −53.90% |
| 64 | Symfony HttpKernel | +26.32% | −17.92% | −22.16% | −0.28% | −34.35% |

## Fresh evidence

Freeze candidate, release, competitor tags and locks, deployment mode,
hardware limits, PHP, OPcache, worker count, tuning, database state,
network and workload before testing. Give each peer equivalent production
tuning. Require independent review of the comparison. Match authentication,
validation, payloads, error counts, retention, tracing, atomic writes,
idempotency and recovery. An unsupported feature excludes the comparison
and must be disclosed. Never disable an ARFA guarantee to win a benchmark.

1. Compare handwritten and candidate paths, including cold start, build
   time, artifact size and warmed steady state. Record allocations,
   queries, peak RSS, CPU per correct response and worker memory growth.
2. Repeat the mixed HTTP fixture at 1, 16 and 64 clients. Rotate profile
   order across 30 independent matched rounds per load. Count only
   verified outcomes including intentional rejections. Any mismatch,
   additional timeout or cross-tenant leak blocks admission.
3. Run the [H12 open-loop protocol](../evidence.md) separately for reads,
   durable creation, replay, conflict and dependency failure. Include
   queue delay, time to confirmed effect, sustained worker load and
   saturation. Report loop lag and backpressure for asynchronous profiles.
4. Predeclare absolute deployment SLOs and resource ceilings for every
   scenario before sampling. Missing ceilings, unsupported comparisons
   and inconclusive bounds leave the affected claim open.

## Proposed limits

| Metric | Against prior release | Against each peer for a leadership claim |
| --- | --- | --- |
| Verified response rate | Loss ≤2% | Strictly higher |
| p95 and p99 independently | Increase ≤3% | Strictly lower |
| CPU per response and end RSS independently | Increase ≤5% | At most 5% higher |

Apply per load and workload. Require simultaneous one-sided 95% bounds
as in H12 for release claims. A median alone cannot satisfy this criterion.
Treat the 5% resource limits as new proposals. A failed competitive test
blocks the leadership claim even if internal non-regression passes.

## Executable screen

Use Python 3.12 and the examples revision above. The historical flag
checks the artifact digest. For new mixed runs use the same CSV schema,
rounds 1 through 30 and the four matched profile names. Map the previous
release to kariricode_base. Preserve raw data and version metadata.

```sh
python3 compare.py --historical "$EXAMPLES/results/kc28i/measurements.csv"
python3 controls.py "$EXAMPLES/results/kc28i/measurements.csv"
python3 compare.py candidate.csv
```

The last command exits unsuccessfully for incomplete data or a missed
median limit. It does not verify response bodies, statistical bounds,
SLOs or deployment equivalence. Those require the independent harness
and review above. CI replays pinned data and injects negative controls.
