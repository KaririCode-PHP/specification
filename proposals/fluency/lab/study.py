"""Score one preassigned, anonymous crossover cohort. No participant data bundled."""
import csv
from math import isfinite
from random import Random
from statistics import median
import sys

FIELDS = ['cohort', 'slot', 'period', 'task', 'api', 'seconds', 'correct', 'assisted', 'invented', 'critical']


def score(rows):
    if len(rows) != 80 or len({r['cohort'] for r in rows}) != 1:
        raise ValueError('Expected one complete cohort')
    pairs = {}
    for r in rows:
        if set(r) != set(FIELDS) or r['cohort'] not in ('human', 'agent'):
            raise ValueError('Invalid schema or cohort')
        i, period = int(r['slot']), int(r['period'])
        if not 0 <= i < 40 or period not in (1, 2):
            raise ValueError('Invalid assignment')
        api = ['explicit', 'typed'][(i + period - 1) % 2]
        task = ['quote', 'freight'][(i // 2 + period - 1) % 2]
        if (api, task) != (r['api'], r['task']) or (i, api) in pairs:
            raise ValueError('Unbalanced or duplicate assignment')
        if any(r[k] not in ('0', '1') for k in ('correct', 'assisted', 'critical')):
            raise ValueError('Invalid flag')
        seconds, invented = float(r['seconds']), int(r['invented'])
        if not isfinite(seconds) or seconds <= 0 or invented < 0:
            raise ValueError('Invalid observation')
        passed = r['correct'] == '1' and r['assisted'] == r['critical'] == '0' and seconds <= 900
        pairs[i, api] = (passed, seconds if passed else 900, invented, int(r['critical']))
    slots = range(40)
    def delta(i):
        return 100 * (pairs[i, 'typed'][1] / pairs[i, 'explicit'][1] - 1)
    rng = Random(4601)
    groups = [list(range(j, 40, 4)) for j in range(4)]
    estimates = sorted(median(delta(i) for group in groups for i in rng.choices(group, k=10))
                       for _ in range(10000))
    result = {'time_change_pct': median(map(delta, slots)), 'upper95': estimates[9749]}
    for api in ('typed', 'explicit'):
        result[api] = [sum(pairs[i, api][j] for i in slots) for j in (0, 2, 3)]
    new, old = result['typed'], result['explicit']
    result['passes_screen'] = (new[0] >= max(32, old[0]) and new[1] <= old[1] and new[2] == 0
                               and result['time_change_pct'] <= -15 and result['upper95'] < 0
                               and all(median(map(delta, group)) <= 0 for group in groups))
    return result


if __name__ == '__main__':
    if sys.argv[1:] == ['--self-test']:
        synthetic = []
        for i in range(40):
            for j in range(2):
                k = (i + j) % 2
                synthetic.append(dict(zip(FIELDS, ['agent', str(i), str(j+1),
                    ['quote','freight'][(i//2+j)%2], ['explicit','typed'][k],
                    ['100','80'][k], '1','0','0','0'])))
        if not score(synthetic)['passes_screen']:
            raise RuntimeError('Positive control')
        synthetic[1]['critical'] = '1'
        if score(synthetic)['passes_screen']:
            raise RuntimeError('Safety veto')
        for bad in (synthetic[:-1], synthetic[:-1] + [synthetic[0]]):
            try:
                score(bad)
            except ValueError:
                continue
            raise RuntimeError('Incomplete data accepted')
        print('Scorer controls passed. No participant trial.')
    else:
        reader = csv.DictReader(sys.stdin)
        if reader.fieldnames != FIELDS:
            raise ValueError(FIELDS)
        print(score(list(reader)))
