"""Run in an offline staging tree, never in a serving directory."""
import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

root = Path(__file__).resolve().parent
sys.path.insert(0, str(root.parent / 'semantic'))
from model import load


def digest(data):
    return hashlib.sha256(data).hexdigest()


def update(path, data):
    if path.exists() and path.read_bytes() == data:
        return
    with tempfile.NamedTemporaryFile(dir=root, delete=False) as f:
        f.write(data)
    os.replace(f.name, path)


def render(model):
    observed = model['observed']
    fields = list(observed['classes']['Line']['properties'])
    if fields != ['quantity', 'months', 'zone']:
        raise ValueError('Review constructor order')
    policy = model['declared']
    if (policy['operation'], policy['effects'], policy['stage'], policy['retention'],
        policy['bindings'], policy['capabilities']) != (
            'EstimateOrder', 'calculation only', 'estimate', 'full',
            {'Tariff': 'trusted configuration'}, ['pricing.read']):
        raise ValueError('Unsupported policy')
    rules = []
    for key in fields:
        bounds = observed['constraints'][key]
        lo, hi = bounds['min'], bounds['max']
        if type(lo) is not int or type(hi) is not int or lo > hi:
            raise ValueError(key)
        rules.append(f"""                if ($data['{key}'] < {lo} || $data['{key}'] > {hi}) {{
                    $errors[] = new PreparationError('{key}', 'range', 'Out of range');
                }}""")
    code = (root / 'factory.tpl').read_text()
    return (code.replace('@COUNT@', str(len(fields)))
            .replace('@SHAPE@', ' && '.join(f"is_int($raw['{k}'] ?? null)" for k in fields))
            .replace('@ARGS@', ', '.join(f"{k}: $data['{k}']" for k in fields))
            .replace('@RULES@', '\n'.join(rules))).encode()


def build():
    model = load()
    if model != json.loads((root.parent / 'semantic/map.json').read_text()):
        raise ValueError('Unreviewed map')
    code = render(model)
    subprocess.run(['php', '-l'], input=code, check=True, stdout=subprocess.PIPE)
    update(root / 'factory.php', code)
    files = ['factory.php', 'factory.tpl', 'build.py', '../semantic/model.py', '../semantic/probe.php', '../semantic/map.json',
             '../semantic/policy.json', '../signatures/Order.php']
    files += ['../signatures/Orders/' + c['file'] for c in model['observed']['classes'].values()]
    hashes = {key: digest((root / key).read_bytes()) for key in files}
    hashes['lock'] = digest((Path(os.environ['EXAMPLES']) / 'framework-orders/composer.lock').read_bytes())
    update(root / 'manifest.json', (json.dumps(hashes, indent=2, sort_keys=True) + '\n').encode())


if __name__ == '__main__':
    build()
