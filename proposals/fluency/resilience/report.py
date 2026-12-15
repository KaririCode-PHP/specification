"""Validate alternating replay batches and summarize paired differences."""
import csv
import math
import statistics
import sys

with open(sys.argv[1] if len(sys.argv) > 1 else "samples.csv", newline="") as source:
    rows = list(csv.DictReader(source))
if len(rows) != 24:
    raise ValueError("Expected 12 pairs")
size = int(rows[0]["n"])
if size not in (500, 2500):
    raise ValueError("Unsupported batch size")
samples = {"direct": [], "guarded": []}
for index, row in enumerate(rows):
    pair, pos = divmod(index, 2)
    profile = ["direct", "guarded"][(pair + pos) % 2]
    if (int(row["pair"]), int(row["position"]), row["profile"], int(row["n"])) != (pair+1, pos+1, profile, size):
        raise ValueError("Unexpected order or batch size")
    values = [float(row[field]) for field in ("mean_us", "p95_us", "p99_us")]
    if not all(math.isfinite(x) and x > 0 for x in values) or values[1] > values[2]:
        raise ValueError("Invalid sample")
    samples[profile].append(values)
for name, batches in samples.items():
    print(name, *(f"{statistics.median(metric):.2f}" for metric in zip(*batches)))
ratios = [(guarded[0] / direct[0] - 1) * 100 for direct, guarded in zip(*samples.values())]
print("paired mean change % (min, median, max)", *(f"{n:.2f}" for n in (min(ratios), statistics.median(ratios), max(ratios))))
