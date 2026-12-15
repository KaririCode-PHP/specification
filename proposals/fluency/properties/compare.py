import csv
from statistics import median
import subprocess
import sys

names = ['php', 'bound', 'inspector', 'laravel', 'symfony']
if '--measure' in sys.argv:
    with open('samples.csv', 'w') as f:
        writer = csv.writer(f, lineterminator='\n')
        writer.writerow(['block', 'profile', 'ns_per_1000'])
        for block in range(20):
            i = block % 5
            order = names[i:] + names[:i]
            for name in (order if block % 10 < 5 else reversed(order)):
                result = subprocess.check_output(['php', '-d', 'opcache.enable_cli=1', '-d', 'opcache.jit=off',
                                                  'check.php', name, 'bench'], text=True)
                writer.writerow([block, name, int(result.splitlines()[-1])])
else:
    for name in names:
        subprocess.run(['php', 'check.php', name], check=True)
with open('samples.csv') as f:
    rows = list(csv.DictReader(f))
data = {(int(r['block']), r['profile']): int(r['ns_per_1000']) for r in rows}
if len(rows) != 100 or len(data) != 100 or min(data.values()) <= 0:
    raise ValueError('Bad samples')
for name in names:
    times = [data[i, name] / 1e6 for i in range(20)]
    change = [100 * (data[i, name] / data[i, 'php'] - 1) for i in range(20)]
    print(name, round(median(times), 2), 'us', round(median(change), 2), '% vs PHP')
