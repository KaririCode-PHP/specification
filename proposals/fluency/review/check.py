"""Validate the public snapshot. Optionally compare with sibling git checkouts."""
import csv
from graphlib import TopologicalSorter
import json
from pathlib import Path
import re
import subprocess
import sys

with Path(__file__).with_name('catalog.csv').open() as source:
    rows = list(csv.DictReader(source))
packages = {r['package'].removeprefix('kariricode/'): r for r in rows if r['package']}
if len({r['repository'] for r in rows}) != len(rows) or len(rows) != 56 or len(packages) != 51:
    raise ValueError('Snapshot membership changed')
graph = {k: r['requires_kariricode'].split() for k, r in packages.items()}
order = list(TopologicalSorter(graph).static_order())
if set(order) != set(packages):
    raise ValueError('Unknown required package')
unknown = [(k, name) for k, r in packages.items() for name in r['suggests_kariricode'].split()
           if name not in packages]
print(len(rows), 'repositories,', len(packages), 'manifests,', sum(map(len, graph.values())),
      'acyclic internal requirements. Unmatched suggestions', unknown)
for row in rows:
    if not re.fullmatch('[a-f0-9]{40}', row['revision']):
        raise ValueError(row)
    if len(sys.argv) == 1:
        continue
    root = Path(sys.argv[1]) / row['repository']
    def git(*args):
        return subprocess.check_output(['git', '-C', root, *args], text=True)
    sha = row['revision']
    paths = git('ls-tree', '-r', '--name-only', sha).splitlines()
    info = json.loads(git('show', sha + ':composer.json')) if 'composer.json' in paths else {}
    def names(field):
        return ' '.join(sorted(n.removeprefix('kariricode/') for n in info.get(field, {})
                               if n.startswith('kariricode/')))
    counts = [str(sum(f.startswith(folder) and f.endswith('.php') for f in paths))
              for folder in ('src/', 'tests/')]
    if list(row.values())[2:] != [info.get('name', ''), names('require'), names('suggest'), *counts]:
        raise ValueError(row)
