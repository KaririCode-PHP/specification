"""One trusted application profile. No project directory supplied by clients."""
from graphlib import TopologicalSorter
import json
from pathlib import Path
import subprocess
import sys

root = Path(__file__).resolve().parent


def build(data, policy):
    classes = data['classes']
    modules = policy['modules']
    owners = {}
    for module, spec in modules.items():
        if set(spec['exports']) - set(spec['owns']) or set(spec['imports']) - modules.keys():
            raise ValueError('Invalid module declaration')
        for symbol in spec['owns']:
            if symbol in owners:
                raise ValueError('Duplicate owner')
            owners[symbol] = module
    if owners.keys() != classes.keys():
        raise ValueError('Incomplete ownership')
    list(TopologicalSorter({k: v['imports'] for k, v in modules.items()}).static_order())
    name = policy['operation']
    op = classes[name]
    signature = op['handle']
    deps = {c: [t for t in item['properties'].values() if t != 'int'] for c, item in classes.items()}
    if set(deps[name]) != set(policy['bindings']):
        raise ValueError('Missing or extra binding')
    deps[name].extend([signature['input'], signature['output']])
    for consumer, providers in deps.items():
        for provider in providers:
            if provider not in owners:
                raise ValueError('Missing provider')
            a, b = owners[consumer], owners[provider]
            if a != b and (b not in modules[a]['imports'] or provider not in modules[b]['exports']):
                raise ValueError('Private dependency or undeclared import')
    list(TopologicalSorter(deps).static_order())
    impact = {}
    for path in signature['reads']:
        receiver, *fields = path.split('.')
        kind = {'this': name, signature['parameter']: signature['input']}[receiver]
        for field in fields:
            symbol = kind + '.' + field
            kind = classes[kind]['properties'][field]
            impact[symbol] = [name + '.handle', signature['output']]
    if set(data['constraints']) != set(classes[signature['input']]['properties']):
        raise ValueError('Incomplete input contract')
    return {'version': 1, 'declared': policy, 'observed': data, 'inferred': {
        'dependencies': deps, 'possibleImpact': impact},
        'unknown': ['transitive effects', 'authorization coverage', 'production lifetime', 'competitive performance']}


def load():
    return build(json.loads(subprocess.check_output(['php', root / 'probe.php'])),
                 json.loads((root / 'policy.json').read_text()))


if __name__ == '__main__':
    model = load()
    if len(sys.argv) == 1:
        print(json.dumps(model, indent=2, sort_keys=True))
    else:
        field = sys.argv[1]
        path = model['inferred']['possibleImpact'].get(field)
        if not path:
            sys.exit('Unknown impact')
        op = model['observed']['classes'][model['declared']['operation']]
        print(' -> '.join([field, *path]), op['file'], op['handle']['line'])
