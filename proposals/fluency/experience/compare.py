"""Matched HTTP comparison. A screening pass cannot authorize release."""
import argparse
import csv
from hashlib import sha256
from math import isfinite
from pathlib import Path
from statistics import median

digest = '9d4648ce1b265cd06944f98f0433be2472ec498a15847ccdf1027bfd020a365d'
loads = (1, 16, 64)
peers = ('kariricode_base', 'laravel', 'symfony')
fields = ('rps', 'p95_ms', 'p99_ms', 'rss_end_MiB', 'server_cpu_pct')


def parse(path, rounds):
    data = {}
    with path.open() as source:
        for row in csv.DictReader(source):
            if row['adapter'] in ('runtime', 'runtime_base'):
                continue
            key = (int(row['clients']), int(row['round']), row['adapter'])
            values = [float(row[f]) for f in fields]
            if key in data or not all(isfinite(v) and v > 0 for v in values) or values[2] < values[1]:
                raise ValueError(key)
            if not 0 < int(row['expected_4xx']) < int(row['responses']):
                raise ValueError('Expected mixed payloads')
            values[4] = values[4] / values[0] * 10000  # server CPU microseconds per response
            data[key] = values
    expected = {(c, r, p) for c in loads for r in range(1, rounds + 1) for p in (*peers, 'kariricode')}
    if set(data) != expected:
        raise ValueError('Incomplete or unexpected matched cells')
    return data


def passes(peer, delta):
    rate, p95, p99, rss, cpu = delta
    if peer == 'kariricode_base':
        return rate >= -2 and max(p95, p99) <= 3 and max(rss, cpu) <= 5
    return rate > 0 and max(p95, p99) < 0 and max(rss, cpu) <= 5


def screen(data, rounds):
    ok = True
    print('clients peer  rps% p95% p99% endRSS% CPU/response%')
    for c in loads:
        for peer in peers:
            pairs = [(data[c, r, 'kariricode'], data[c, r, peer]) for r in range(1, rounds + 1)]
            delta = [median(100 * (a[i] - b[i]) / b[i] for a, b in pairs) for i in range(5)]
            result = passes(peer, delta)
            print(c, peer, *(f'{v:+.2f}' for v in delta), 'pass' if result else 'HOLD')
            ok &= result
    return ok


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('csv', type=Path)
    parser.add_argument('--historical', action='store_true')
    args = parser.parse_args()
    if args.historical and sha256(args.csv.read_bytes()).hexdigest() != digest:
        raise SystemExit('Historical artifact mismatch')
    rounds = 5 if args.historical else 30
    data = parse(args.csv, rounds)
    ok = screen(data, rounds)
    if args.historical:
        print('Historical evidence only')
    elif not ok:
        raise SystemExit('Hold for investigation')
