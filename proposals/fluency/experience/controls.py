"""Boundary checks plus regression injections against the pinned experiment."""
import contextlib
import io
from pathlib import Path
import sys
from compare import parse, passes, screen

for peer, good in [('kariricode_base', [-2, 3, 3, 5, 5]), ('laravel', [1, -1, -1, 5, 5]),
                   ('symfony', [1, -1, -1, 5, 5])]:
    if not passes(peer, good):
        raise AssertionError(peer)
    for i in range(5):
        bad = good.copy()
        bad[i] += -1 if i == 0 else 1
        if passes(peer, bad):
            raise AssertionError((peer, i))

data = parse(Path(sys.argv[1]), 5)
with contextlib.redirect_stdout(io.StringIO()):
    if not screen(data, 5):
        raise AssertionError('Historical result changed')
    for r in range(1, 6):
        data[16, r, 'kariricode'][2] *= 3
    if screen(data, 5):
        raise AssertionError('Tail regression hidden by other loads')
print('Threshold and tail regression controls passed')
