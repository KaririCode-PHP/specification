<?php

declare(strict_types=1);

use KaririCode\Validator\Attribute\Validate;

require_once __DIR__ . '/../native/compiler.php';

function fields(string $class): array
{
    $reflection = new ReflectionClass($class);
    $constructor = $reflection->getConstructor();
    if (!$reflection->isReadOnly() || !$constructor?->isPublic()) {
        problem('input', $class);
    }
    $fields = [];
    foreach ($constructor->getParameters() as $param) {
        $name = $param->name;
        if (!$param->isPromoted() || $param->isOptional() || $param->isPassedByReference()
            || typeName($param->getType(), $class) !== 'int') {
            problem('integer-field', $class, $name);
        }
        $property = $reflection->getProperty($name);
        $attrs = $property->getAttributes();
        if (!$property->isPublic() || $property->getHooks() || count($attrs) !== 1
            || $attrs[0]->getName() !== Validate::class) {
            problem('field-contract', $class, $name);
        }
        $args = $attrs[0]->getArguments();
        $bounds = $args[0][1] ?? null;
        if (!is_array($bounds) || !is_int($bounds['min'] ?? null) || !is_int($bounds['max'] ?? null)
            || count($bounds) !== 2 || $args !== [['range', $bounds]]
            || $bounds['min'] > $bounds['max'] || $bounds['min'] === PHP_INT_MIN) {
            problem('range', $class, $name);
        }
        $fields[$name] = [$bounds['min'], $bounds['max']];
    }
    return $fields;
}

function preparation(array $fields): string
{
    $checks = $rules = $args = [];
    foreach ($fields as $name => [$lo, $hi]) {
        $checks[] = "is_int(\$raw['$name'] ?? null)";
        $args[] = "$name: \$data['$name']";
        $rules[] = <<<PHP
                if (\$data['$name'] < $lo || \$data['$name'] > $hi) {
                    \$errors[] = new PreparationError('$name', 'range', 'Out of range');
                }
PHP;
    }
    return strtr(file_get_contents(__DIR__ . '/Prepare.tpl'), [
        '@COUNT@'=>(string)count($fields), '@SHAPE@'=>implode("\n                && ", $checks),
        '@ARGS@'=>implode(', ', $args), '@RULES@'=>implode("\n", $rules),
    ]);
}

function plan(array $stages): string
{
    $bindings = [EstimateOrder::class=>'$operation', Billing\AddTax::class=>'$tax'];
    $current = Line::class;
    $calls = [];
    foreach ($stages as $name => $class) {
        if (!is_string($name) || !preg_match('/^[a-z][a-z0-9_]*$/D', $name)
            || !is_string($class) || !isset($bindings[$class])) {
            problem('stage-binding', (string)$name);
        }
        $method = new ReflectionMethod($class, 'handle');
        $input = $method->getParameters()[0] ?? null;
        if (!$method->isPublic() || $method->isStatic() || $method->getNumberOfParameters() !== 1
            || $input->isPassedByReference() || $input->isVariadic()
            || typeName($input->getType(), $class) !== $current) {
            problem('stage-input', $name, $current);
        }
        $current = typeName($method->getReturnType(), $class);
        $calls[] = "                Stage::data('$name', " . $bindings[$class] . '->handle(...)),';
        unset($bindings[$class]);
    }
    if ($bindings || $current !== Billing\Quote::class) {
        problem('incomplete-quote', $current);
    }
    return str_replace('@STAGES@', implode("\n", $calls), file_get_contents(__DIR__ . '/Plan.tpl'));
}

function compileQuote(string $out): array
{
    $root = __DIR__ . '/../modular';
    require_once __DIR__ . '/../signatures/Order.php';
    $files = array_diff(glob("$root/*.php"), ["$root/test.php", "$root/bench.php", "$root/compose.php"]);
    require_once "$root/Pricing.php";
    foreach ($files as $file) {
        require_once $file;
    }
    $input = fields(Line::class);
    if (array_keys($input) !== ['quantity', 'months', 'zone']) {
        problem('cli-order', Line::class);
    }
    $code = ['Prepare'=>preparation($input), 'Plan'=>plan(require __DIR__ . '/quote.php')];
    $rebuilt = [];
    foreach ($code as $name => $php) {
        token_get_all($php, TOKEN_PARSE);
        $path = "$out/$name.php";
        if (!is_file($path) || file_get_contents($path) !== $php) {
            if (file_put_contents($path, $php) !== strlen($php)) {
                problem('write', $name);
            }
            $rebuilt[] = $name;
        }
        require_once $path;
    }
    $types = reflectTypes(discover([...glob(__DIR__ . '/../signatures/Orders/*.php'), ...$files,
        "$out/Prepare.php", "$out/Plan.php"]));
    return [...$rebuilt, ...compileGraph($types, $out, [...EXPORTS, Orders\Prepare::class, EstimateOrder::class],
        "$out/Prepare.php")];
}
