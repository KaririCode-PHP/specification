"""Describe paired batch means. Timings are not CI limits."""
import csv
import math
from pathlib import Path
from statistics import median
import sys

with (Path(sys.argv[1]) if len(sys.argv) > 1 else Path(__file__).with_name('samples.csv')).open() as f:
    rows = list(csv.DictReader(f))
times = {(r['case'], int(r['block']), r['adapter']): float(r['us']) for r in rows}
if len(rows) != 144 or len(times) != len(rows) or not all(math.isfinite(x) and x > 0 for x in times.values()):
    raise ValueError('Invalid timing observations')
for case in ('create', 'replay', 'read'):
    a, b = ([times[case, i, name] for i in range(24)] for name in ('pdo', 'database'))
    ratios = [100 * (y / x - 1) for x, y in zip(a, b)]
    print(f'{case} PDO {median(a):.1f} us Database {median(b):.1f} us paired {median(ratios):+.2f}%')
