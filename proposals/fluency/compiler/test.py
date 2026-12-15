from copy import deepcopy
from pathlib import Path
from tempfile import TemporaryDirectory

import build as c

types = c.inspect()


def reject(code, name, field, key, value):
    changed = deepcopy(types)
    changed[name][field][key] = value
    try:
        with TemporaryDirectory() as tmp:
            c.build(Path(tmp), changed)
    except c.Diagnostic as error:
        assert error.detail['code'] == code and error.detail['path'], error
        return
    raise AssertionError(code)


reject('cycle', 'Pricing\\Snapshot', 'properties', 'loop', c.PLAN)
reject('cycle', c.TAX, 'args', 'self', c.TAX)
reject('private', c.PLAN, 'properties', 'quote', 'Billing\\Quote')
reject('import', c.ENDPOINT, 'properties', 'tax', c.TAX)
reject('unknown', c.PLAN, 'args', 'db', 'Missing')
reject('binding', c.TAX, 'args', 'extra', 'int')
reject('stage', c.TAX, 'stage', 0, 'int')

with TemporaryDirectory() as tmp:
    out = Path(tmp) / 'generated'
    all_factories = ['Billing', 'Checkout', 'Channels']
    assert c.build(out, types) == all_factories
    before = {p: p.stat().st_mtime_ns for p in out.iterdir()}
    assert c.build(out, types) == []
    assert all(p.stat().st_mtime_ns == t for p, t in before.items())
    for name, expected in [(c.ENDPOINT, ['Channels']), (c.PLAN, ['Checkout', 'Channels']),
                           (c.TAX, all_factories), ('Tariff', all_factories)]:
        source = types[name]['file']
        replacement = Path(tmp) / 'changed.php'
        replacement.write_bytes(Path(source).read_bytes() + b'\n')
        types[name]['file'] = str(replacement)
        assert c.build(out, types) == expected
        types[name]['file'] = source
        assert c.build(out, types) == expected
    (out / 'Checkout.php').write_text('corrupt')
    assert c.build(out, types) == ['Checkout']
    assert {p.name: p.read_bytes() for p in out.iterdir()} == {
        p.name: p.read_bytes() for p in (c.ROOT / 'generated').iterdir()}
print('Graph, invalidation and reproducibility passed')
