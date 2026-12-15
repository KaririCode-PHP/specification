"""Report medians of batch statistics after checking the balanced design."""
import csv
import math
import sys
from collections import Counter
from statistics import median

with open(sys.argv[1] if len(sys.argv) > 1 else "samples.csv", newline="") as source:
    rows = list(csv.DictReader(source))

names = ("memory", "sqlite", "postgres")
orders = Counter()
if len(rows) != 36:
    raise ValueError("Expected 36 batches")
for number in range(1, 13):
    batch = [row for row in rows if int(row["round"]) == number]
    if [int(row["position"]) for row in batch] != [1, 2, 3]:
        raise ValueError("Incomplete round")
    order = tuple(row["adapter"] for row in batch)
    if set(order) != set(names):
        raise ValueError("Unmatched profiles")
    orders[order] += 1
if len(orders) != 6 or set(orders.values()) != {2}:
    raise ValueError("Unbalanced order")
for row in rows:
    stats = [float(row[key]) for key in ("mean_us", "p95_us", "p99_us")]
    if row["iterations"] != "500" or any(not math.isfinite(x) or x <= 0 for x in stats) or stats[1] > stats[2]:
        raise ValueError("Invalid sample")
for name in names:
    selected = [row for row in rows if row["adapter"] == name]
    print(name, *(format(median(float(row[key]) for row in selected), ".2f")
                  for key in ("mean_us", "p95_us", "p99_us")))
