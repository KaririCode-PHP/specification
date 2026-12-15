"""Offline FL-08 compiler for the closed FL-07 inventory."""
import hashlib
import json
from pathlib import Path
import subprocess
import sys

ROOT = Path(__file__).resolve().parent
CATALOG = 'Pricing\\Catalog'
PLAN = 'Checkout\\Plan'
TAX = 'Billing\\AddTax'
ENDPOINT = 'Channels\\EstimateEndpoint'
FLOW = 'KaririCode\\Framework\\Flow\\Flow'
EXPORTS = {
    'Pricing': {CATALOG, 'Tariff', 'Pricing\\Snapshot'},
    'Orders': {'Estimate'},
    'Billing': {TAX},
    'Checkout': {PLAN},
    'Channels': {ENDPOINT},
}
ALLOWED = {'Pricing': set(), 'Orders': {'Pricing'}, 'Billing': {'Orders'},
           'Checkout': {'Pricing', 'Billing', 'Orders'}, 'Channels': {'Checkout'}}
INPUTS = {(PLAN, 'revision'): 'int', (TAX, 'basisPoints'): 'int'}
# The catalog implementation is a deployment decision.
PARAMS = {CATALOG: 'catalog', 'revision': 'revision', 'basisPoints': 'basisPoints'}


class Diagnostic(Exception):
    def __init__(self, code, path, hint):
        self.detail = dict(code=code, path=path, hint=hint)
        super().__init__(json.dumps(self.detail))


def inspect():
    result = subprocess.run(['php', ROOT / 'probe.php'], capture_output=True, text=True)
    if result.returncode:
        raise Diagnostic('probe', ['probe.php'], result.stderr or result.stdout)
    return json.loads(result.stdout)


def owner(name):
    if name == 'Tariff':
        return 'Pricing'
    return name.partition('\\')[0] if '\\' in name else 'Orders'


def ordered(edges):
    done = []

    def visit(node, trail):
        if node in trail:
            raise Diagnostic('cycle', trail + [node], 'Remove a dependency on this path')
        if node not in done:
            for dep in sorted(edges[node]):
                visit(dep, trail + [node])
            done.append(node)

    for node in edges:
        visit(node, [])
    return done


def analyze(types):
    # Body-only dependencies of the handwritten FL-07 composition root.
    edges = {m: set() for m in ALLOWED}
    edges['Checkout'].add('Orders')
    for name, info in types.items():
        module = owner(name)
        refs = [*info['args'].values(), *info['properties'].values(), *info.get('stage', [])]
        for ref in refs:
            if ref == 'int' or (name == PLAN and ref == FLOW):
                continue
            if ref not in types:
                raise Diagnostic('unknown', [name, ref], 'Register the missing type')
            target = owner(ref)
            if target == module:
                continue
            if ref not in EXPORTS[target]:
                raise Diagnostic('private', [name, ref], 'Depend on an exported contract')
            edges[module].add(target)
    order = ordered(edges)
    for module in order:
        for dep in sorted(edges[module] - ALLOWED[module]):
            raise Diagnostic('import', [module, dep], 'Remove the forbidden import')
    if types['EstimateOrder']['stage'] != ['Line', 'Estimate'] or types[TAX]['stage'] != [
            'Estimate', 'Billing\\Quote']:
        raise Diagnostic('stage', ['EstimateOrder', TAX], 'Restore Line -> Estimate -> Quote')
    return edges, order


def resolve(types, name, trail=()):
    if name in trail:
        raise Diagnostic('cycle', [*trail, name], 'Break the constructor cycle')
    needs, args = {}, []
    for key, ref in types[name]['args'].items():
        if ref == CATALOG:
            needs[CATALOG] = CATALOG
            value = '$catalog'
        elif INPUTS.get((name, key)) == ref:
            needs[key] = ref
            value = '$' + key
        elif ref in (PLAN, TAX, ENDPOINT):
            nested, _ = resolve(types, ref, (*trail, name))
            needs.update(nested)
            value = owner(ref) + '(' + ', '.join('$' + PARAMS[k] for k in nested) + ')'
        else:
            raise Diagnostic('binding', [*trail, name, key, ref], 'Declare a trusted input or provider')
        args.append(f'{key}: {value}')
    return needs, args


def render(name, resolved):
    inputs, args = resolved
    params = ', '.join(('int' if typ == 'int' else '\\' + typ) + ' $' + PARAMS[k]
                       for k, typ in inputs.items())
    return (f'function {owner(name)}({params}): \\{name}\n'
            '{\n' + f'    return new \\{name}({", ".join(args)});\n' + '}\n')


def digest(data):
    return hashlib.sha256(data).hexdigest()


def build(out, types):
    edges, order = analyze(types)
    providers = {owner(n): (n, resolve(types, n)) for n in (TAX, PLAN, ENDPOINT)}
    out.mkdir(exist_ok=True)
    index = out / 'graph.json'
    previous = json.loads(index.read_text()) if index.exists() else {}
    graph, rebuilt = {}, []
    compiler = [digest((ROOT / f).read_bytes()) for f in ('probe.php', 'build.py')]
    for module in order:
        sources = {n: digest(Path(t['file']).read_bytes()) for n, t in types.items()
                   if owner(n) == module}
        if module == 'Orders':
            sources['FL06'] = digest((ROOT / '../compiled/manifest.json').read_bytes())
        deps = {m: graph[m]['key'] for m in sorted(edges[module])}
        key = digest(json.dumps([compiler, sources, deps], sort_keys=True).encode())
        entry = graph[module] = dict(key=key, imports=list(deps))
        if module not in providers:
            continue
        path = out / (module + '.php')
        old = previous.get(module, {})
        if old.get('key') == key and path.exists() and digest(path.read_bytes()) == old.get('sha'):
            entry['sha'] = old['sha']
            continue
        code = '<?php\n\ndeclare(strict_types=1);\n\nnamespace Generated;\n\n' + render(*providers[module])
        subprocess.run(['php', '-l'], input=code, text=True, check=True, capture_output=True)
        path.write_text(code)
        entry['sha'] = digest(code.encode())
        rebuilt.append(module)
    if graph != previous:
        index.write_text(json.dumps(graph, indent=2) + '\n')
    return rebuilt


if __name__ == '__main__':
    try:
        print(json.dumps({'rebuilt': build(ROOT / 'generated', inspect())}))
    except Diagnostic as error:
        print(error, file=sys.stderr)
        sys.exit(1)
