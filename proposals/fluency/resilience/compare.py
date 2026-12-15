"""Validate balanced FL-14B blocks and summarize paired replay differences."""
import csv
import itertools
import math
import statistics
import sys

PROFILES = ("direct", "guarded", "local")
METRICS = ("mean_us", "p95_us", "p99_us")
ORDERS = list(itertools.permutations(PROFILES))


def compare(path):
    with open(path, newline="", encoding="utf-8") as source:
        rows = list(csv.DictReader(source))
    if len(rows) != 36:
        raise ValueError("Expected 12 three-profile blocks")
    size = int(rows[0]["n"])
    if size not in (500, 2500, 100_000):
        raise ValueError("Unsupported batch size")
    samples = {profile: [] for profile in PROFILES}
    for index, row in enumerate(rows):
        block, pos = divmod(index, 3)
        want = block + 1, pos + 1, ORDERS[block % len(ORDERS)][pos], size
        got = int(row["pair"]), int(row["position"]), row["profile"], int(row["n"])
        if got != want:
            raise ValueError(f"Unexpected batch: {got}, want {want}")
        values = tuple(float(row[name]) for name in METRICS)
        if not all(math.isfinite(n) and n > 0 for n in values) or values[1] > values[2]:
            raise ValueError(f"Invalid sample: {values}")
        samples[row["profile"]].append(values)

    print(f"{path}: {size} calls per batch, 12 blocks")
    print("profile | median batch mean | median batch p95 | median batch p99 (µs)")
    for profile, batches in samples.items():
        print(profile, *(f"{statistics.median(values):.2f}" for values in zip(*batches)))
    for profile, baseline in (("guarded", "direct"), ("local", "direct"), ("local", "guarded")):
        for i, metric in enumerate(METRICS):
            ratios = [(a[i] / b[i] - 1) * 100 for a, b in zip(samples[profile], samples[baseline])]
            print(f"{profile}/{baseline} {metric} % (min, median, max)",
                  *(f"{n:.2f}" for n in (min(ratios), statistics.median(ratios), max(ratios))))


if __name__ == "__main__":
    for sample in sys.argv[1:]:
        compare(sample)
