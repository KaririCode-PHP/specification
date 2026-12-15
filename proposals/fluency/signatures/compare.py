import csv
import json
import math
from statistics import median
import subprocess
import sys

modes = 'direct interpreted cached bound generated laravel symfony'.split()
cases = ('bind', 'run', 'rebuild')
if '--measure' in sys.argv:
    with open('samples.csv', 'w') as f:
        writer = csv.writer(f, lineterminator='\n')
        writer.writerow(['block', 'mode', *cases])
        for block in range(14):
            i = block % 7
            order = modes[i:] + modes[:i]
            for mode in (order if block < 7 else reversed(order)):
                values = json.loads(subprocess.check_output(['php', '-d', 'opcache.enable_cli=1',
                    '-d', 'opcache.jit=off', 'test.php', mode, 'bench']))
                writer.writerow([block, mode, *(values[k] for k in cases)])
else:
    for mode in modes:
        subprocess.run(['php', 'test.php', mode], check=True)

with open('samples.csv') as f:
    rows = list(csv.DictReader(f))
data = {(int(r['block']), r['mode'], k): float(r[k]) for r in rows for k in cases}
if len(rows) != 98 or len(data) != 294 or not all(math.isfinite(v) and v > 0 for v in data.values()):
    raise ValueError('Invalid samples')
for mode in modes:
    print(mode, *(round(median(data[i, mode, k] for i in range(14))/1000, 2) for k in cases),
          round(median(100*(data[i, mode, 'run']/data[i, 'direct', 'run']-1) for i in range(14)), 2))
