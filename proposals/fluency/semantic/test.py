from copy import deepcopy
import json
from model import load, build, root

actual = load()
if actual != json.loads((root / 'map.json').read_text()):
    raise ValueError('Review semantic drift before regenerating map.json')
for label in ('cycle', 'private', 'missing import', 'missing binding', 'duplicate', 'constraint', 'property', 'type cycle'):
    data, policy = deepcopy((actual['observed'], actual['declared']))
    modules = policy['modules']
    match label:
        case 'cycle':
            modules['Pricing']['imports'].append('Orders')
        case 'private':
            modules['Pricing']['exports'].clear()
        case 'missing import':
            modules['Orders']['imports'].clear()
        case 'missing binding':
            policy['bindings'].clear()
        case 'duplicate':
            modules['Orders']['owns'].append('Tariff')
        case 'constraint':
            del data['constraints']['months']
        case 'property':
            data['classes']['EstimateOrder']['handle']['reads'].append('line.missing')
        case 'type cycle':
            data['classes']['Line']['properties']['months'] = 'Line'
    try:
        build(data, policy)
    except (ValueError, KeyError):
        continue
    raise AssertionError(label)
print('Snapshot and eight negative controls passed')
