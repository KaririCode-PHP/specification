"""A change must earn its impact report by producing a reproducible example."""
from pathlib import Path
import json
import os
import shutil
import subprocess
from tempfile import TemporaryDirectory

source = Path(__file__).resolve().parent
profiles = ('local', 'carrier', 'pricing')


def check(ok, label):
    if not ok:
        raise AssertionError(label)


def build(src, profile, *options):
    return subprocess.check_output(['php', src / 'build.php', profile, *options], text=True)


def exercise(src, profile, threshold):
    graph = json.loads(build(src, profile, 'json'))
    steps = graph['steps']
    check([s['output'] for s in steps] == {
        'local': ['Subtotal', 'Shipping', 'Quote'],
        'carrier': ['Subtotal', 'Quote'],
        'pricing': ['Subtotal'],
    }[profile], graph)
    if profile != 'pricing':
        check(graph['projection']['reads'] == ['subtotal.cents', 'shipping.cents'], 'hook')
    if profile == 'local':
        check(steps[1]['reads'] == ['Subtotal::$cents', 'Zone::$feeCents'], steps[1])
    with TemporaryDirectory() as folder:
        bundle = Path(folder)
        for step in steps:
            path = step['source']
            (bundle / path).parent.mkdir(parents=True, exist_ok=True)
            shutil.copy(src / path, bundle / path)
        for value in set(graph['inputs']) | {s['output'] for s in steps}:
            (bundle / 'Values').mkdir(exist_ok=True)
            shutil.copy(src / 'Values' / (value + '.php'), bundle / 'Values')
        shutil.copy(src / 'observe.php', bundle)
        compiled = build(src, profile)
        check(compiled == build(src, profile), 'nondeterministic plan')
        (bundle / 'plan.php').write_text(compiled)
        rows = subprocess.check_output(['php', '-n', 'observe.php', profile], cwd=bundle,
                                       env={k: os.environ[k] for k in ('PATH', 'LD_LIBRARY_PATH') if k in os.environ}, text=True).splitlines()
    check(len(rows) == 15000, 'row count')
    for cents, row in enumerate(rows, 1):
        fee = 350 if profile == 'carrier' else (750 if cents < threshold else 0)
        expected = str(cents) if profile == 'pricing' else f'{cents},{fee},{cents + fee}'
        check(row == expected, (profile, cents, row))
    return graph, rows


subprocess.run(['php', source / 'negative.php'], check=True)
with TemporaryDirectory() as tmp:
    edited = Path(tmp) / 'edited'
    shutil.copytree(source, edited)
    policy = edited / 'Delivery/shipping.php'
    policy.write_text(policy.read_text().replace('10000', '12000'))
    for profile in profiles:
        old, before = exercise(source, profile, 10000)
        new, after = exercise(edited, profile, 12000)
        changed = [i for i, (a, b) in enumerate(zip(before, after), 1) if a != b]
        check(changed == (list(range(10000, 12000)) if profile == 'local' else []), profile)
        check((old != new) == (profile == 'local'), 'shipping source reachability')
        print(profile, len(changed), 'changed')
        if changed:
            index = changed[0] - 1
            print('First witness (subtotal, shipping, total)', before[index], '->', after[index])
        else:
            # Also build from a checkout where the entire Delivery directory is absent.
            if (edited / 'Delivery').exists():
                (edited / 'Delivery').rename(Path(tmp) / 'outside')
            check(build(edited, profile) == build(source, profile), 'removal changed plan')

    # A source edit is a reason to investigate, not evidence of a changed outcome.
    (Path(tmp) / 'outside').rename(edited / 'Delivery')
    policy.write_text((source / 'Delivery/shipping.php').read_text() + '\n')
    old, before = exercise(source, 'local', 10000)
    new, after = exercise(edited, 'local', 10000)
    check(old != new and before == after, 'cosmetic edit')
    print('Cosmetic change detected with no output difference in the sample')
