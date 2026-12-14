"""Paired block bootstrap for a single local PHP process."""
import csv
import sys
from pathlib import Path
from random import Random
from statistics import median

rng = Random(13046)
with (Path(sys.argv[1]) if len(sys.argv) > 1 else Path(__file__).with_name('samples.csv')).open() as source:
    rows = list(csv.DictReader(source))
names = ['explicit', 'staged', 'factory', 'typed']
data = {(r['case'], int(r['block']), r['syntax']): float(r['ns']) for r in rows}
if len(rows) != len(data) or len(data) != 384 or not all(0 < v < float('inf') for v in data.values()):
    raise ValueError('Invalid measurements')
for case in ['build', 'execute', 'rebuild']:
    for name in names:
        series = [data[case, i, name] for i in range(32)]
        ratios = [100 * (v / data[case, i, names[0]] - 1) for i, v in enumerate(series)]
        dist = sorted(median(rng.choices(ratios, k=32)) for _ in range(10000))
        print(f'{case:8} {name:8} {median(series):8.1f} ns {median(ratios):+6.2f}% [{dist[249]:+.2f}, {dist[9749]:+.2f}]')
