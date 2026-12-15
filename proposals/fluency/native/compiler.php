<?php

declare(strict_types=1);

require_once __DIR__ . '/scan.php';

const PORT = Pricing\Catalog::class;
const ROOT_TYPE = Channels\EstimateEndpoint::class;
const IMPORTS = [
    'Pricing'=>[], 'Infrastructure'=>['Pricing'], 'Orders'=>['Pricing'],
    'Billing'=>['Orders'], 'Checkout'=>['Pricing', 'Orders', 'Billing'], 'Channels'=>['Checkout'],
];
const EXPORTS = [PORT, Pricing\Snapshot::class, Tariff::class, Estimate::class,
    Billing\AddTax::class, Checkout\Plan::class];

function owner(string $name): string
{
    return str_contains($name, '\\') ? explode('\\', $name)[0] : ($name === 'Tariff' ? 'Pricing' : 'Orders');
}

function visit(string $module, array $edges, array &$order, array $trail = []): void
{
    if (isset($order[$module])) {
        return;
    }
    if (in_array($module, $trail, true)) {
        problem('cycle', ...[...$trail, $module]);
    }
    foreach ($edges[$module] as $dep => $_) {
        visit($dep, $edges, $order, [...$trail, $module]);
    }
    $order[$module] = $edges[$module];
}

function graph(array $types, array $exports = EXPORTS): array
{
    $edges = [];
    foreach ($types as $name => $entry) {
        $module = owner($name);
        if (!isset(IMPORTS[$module])) {
            problem('module-policy', $module);
        }
        $edges[$module] ??= [];
        $refs = $entry['refs'] + array_fill_keys([...$entry['args'], ...($entry['stage'] ?? [])], 'signature');
        foreach ($refs as $ref => $kind) {
            if (!isset($types[$ref])) {
                if (in_array($ref, ['int','array','PDO','InvalidArgumentException','DomainException',
                    'OutOfBoundsException'], true) || str_starts_with($ref, 'KaririCode\\Framework\\')) {
                    continue;
                }
                problem('unknown', $name, $ref);
            }
            $dep = owner($ref);
            if ($dep === $module) {
                continue;
            }
            if (!in_array($ref, $exports, true) && !($kind === 'boot' && $ref === 'EstimateOrder')) {
                problem('private', $name, $ref);
            }
            $edges[$module][$dep][] = [$name, $kind, $ref];
        }
    }
    $order = [];
    foreach ($edges as $module => $deps) {
        visit($module, $edges, $order);
        foreach (array_keys($deps) as $dep) {
            if (!in_array($dep, IMPORTS[$module], true)) {
                problem('import', $module, $dep);
            }
        }
    }
    if (($types['EstimateOrder']['stage'] ?? []) !== ['Line', 'Estimate']
        || ($types[Billing\AddTax::class]['stage'] ?? []) !== ['Estimate', Billing\Quote::class]) {
        problem('stage', 'estimate', 'tax');
    }
    return $order;
}

function resolve(string $name, array $types, array &$plans, array $trail = []): array
{
    if (in_array($name, $trail, true)) {
        problem('constructor-cycle', ...[...$trail, $name]);
    }
    $module = owner($name);
    $inputs = $args = [];
    foreach ($types[$name]['args'] as $key => $ref) {
        if ($ref === PORT) {
            $inputs['catalog'] = '\\' . PORT;
            $value = '$catalog';
        } elseif ($ref === 'int' && in_array("$name.$key", ['Checkout\\Plan.revision', 'Billing\\AddTax.basisPoints'], true)) {
            $inputs[$key] = 'int';
            $value = '$' . $key;
        } elseif (isset($types[$ref]) && (new ReflectionClass($ref))->isInstantiable()) {
            $nested = resolve($ref, $types, $plans, [...$trail, $name]);
            $inputs += $nested;
            $value = owner($ref) . '(' . implode(', ', array_map(fn($k) => '$' . $k, array_keys($nested))) . ')';
        } else {
            problem('binding', $name, $key);
        }
        $args[] = "$key: $value";
    }
    if (isset($plans[$module]) && $plans[$module]['name'] !== $name) {
        problem('ambiguous-provider', $module);
    }
    $plans[$module] = compact('name', 'inputs', 'args');
    return $inputs;
}

function render(string $module, array $plan): string
{
    $params = [];
    foreach ($plan['inputs'] as $key => $type) {
        $params[] = "$type \$$key";
    }
    $name = '\\' . $plan['name'];
    return "<?php\n\ndeclare(strict_types=1);\n\nnamespace Generated;\n\n"
        . "function $module(" . implode(', ', $params) . "): $name\n{\n"
        . "    return new $name(" . implode(', ', $plan['args']) . ");\n}\n";
}

function compileGraph(array $types, string $out, array $exports = EXPORTS, ?string $ordersSource = null): array
{
    $graph = graph($types, $exports);
    if (!isset($types[ROOT_TYPE])) {
        problem("missing-root", ROOT_TYPE);
    }
    $plans = $index = $rebuilt = [];
    resolve(ROOT_TYPE, $types, $plans);
    $path = "$out/graph.json";
    $old = is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    $tool = [hash_file('sha256', __FILE__), hash_file('sha256', __DIR__ . '/scan.php')];
    foreach ($graph as $module => $deps) {
        $parts = $tool;
        foreach ($types as $name => $type) {
            if (owner($name) === $module) {
                $parts[$name] = hash_file('sha256', $type['file']);
            }
        }
        if ($module === 'Orders') {
            $parts[] = hash_file('sha256', $ordersSource ?? __DIR__ . '/../compiled/manifest.json');
        }
        foreach ($deps as $dep => $_) {
            $parts[] = $index[$dep]['key'];
        }
        $key = hash('sha256', serialize([$parts, $plans[$module] ?? null]));
        $index[$module] = compact('key', 'deps');
        if (!isset($plans[$module])) {
            continue;
        }
        $file = "$out/$module.php";
        if (($old[$module]['key'] ?? null) === $key && is_file($file)
            && ($old[$module]['sha'] ?? null) === hash_file('sha256', $file)) {
            $index[$module]['sha'] = $old[$module]['sha'];
            continue;
        }
        $code = render($module, $plans[$module]);
        token_get_all($code, TOKEN_PARSE);
        if (file_put_contents($file, $code) !== strlen($code)) {
            problem('write', $module);
        }
        $index[$module]['sha'] = hash('sha256', $code);
        $rebuilt[] = $module;
    }
    if ($index !== $old && !file_put_contents($path, json_encode($index, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n")) {
        problem('write', 'graph');
    }
    return $rebuilt;
}
