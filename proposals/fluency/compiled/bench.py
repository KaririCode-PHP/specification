import csv
import json
from statistics import median
import subprocess
import sys

modes = ['compiled', 'cached', 'interpreted', 'direct']
if sys.argv[1:] == ['--measure']:
    rows = []
    for i in range(12):
        for mode in modes:
            data = subprocess.check_output(['php', '-d', 'opcache.enable_cli=1',
                                            '-d', 'opcache.jit=off', 'benchmark.php', mode])
            rows.append([i, mode, *json.loads(data)])
        modes.append(modes.pop(0))
    with open('samples.csv', 'w') as f:
        writer = csv.writer(f, lineterminator='\n')
        writer.writerow('round mode startup_ns bind_ns mean_ns p95_ns p99_ns rss_kib'.split())
        writer.writerows(rows)

with open('samples.csv') as f:
    rows = list(csv.DictReader(f))
for mode in modes:
    print(mode, *[round(median(float(r[k]) for r in rows if r['mode'] == mode))
                  for k in list(rows[0])[2:]])
