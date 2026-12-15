<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};
use KaririCode\Framework\Preparation\{Preparation, PreparationError};
use KaririCode\Framework\State\RetentionPolicy;
use KaririCode\Validator\Attribute\Validate;

require getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';
require __DIR__ . '/Order.php';

function describe(object $operation): array
{
    $method = new ReflectionMethod($operation, 'handle');
    $arg = $method->getParameters()[0] ?? null;
    if (!$method->isPublic() || $method->isStatic() || $method->getNumberOfParameters() !== 1
        || $arg->isOptional() || $arg->isPassedByReference() || $method->returnsReference()
        || (string) $arg->getType() !== Line::class || (string) $method->getReturnType() !== Estimate::class) {
        throw new LogicException('Expected handle(Line): Estimate');
    }
    $ranges = [];
    foreach ((new ReflectionClass(Line::class))->getConstructor()->getParameters() as $field) {
        $property = new ReflectionProperty(Line::class, $field->name);
        $attrs = $property->getAttributes(Validate::class);
        if (!$field->isPromoted() || !$property->isPublic() || (string) $field->getType() !== 'int'
            || count($attrs) !== 1 || count($property->getAttributes()) !== 1) {
            throw new LogicException('Unsupported field');
        }
        $rules = $attrs[0]->newInstance()->rules;
        $bounds = $rules[0][1] ?? [];
        if (count($rules) !== 1 || ($rules[0][0] ?? null) !== 'range' || count($rules[0]) !== 2
            || !is_array($bounds) || count($bounds) !== 2 || !is_int($bounds['min'] ?? null)
            || !is_int($bounds['max'] ?? null) || $bounds['min'] > $bounds['max']) {
            throw new LogicException('Unsupported validation');
        }
        $ranges[$field->name] = [$bounds['min'], $bounds['max']];
    }
    return $ranges;
}

function invalid(string $field): PreparationError
{
    return new PreparationError($field, 'range', 'Out of range');
}

function applyRanges(array $data, array $ranges): array
{
    $errors = [];
    foreach ($ranges as $field => [$min, $max]) {
        if ($data[$field] < $min || $data[$field] > $max) {
            $errors[] = invalid($field);
        }
    }
    return $errors;
}

function emitValidator(array $ranges): string
{
    $lines = ['<?php', 'declare(strict_types=1);', 'return static function (array $data): array {', '    $errors = [];'];
    foreach ($ranges as $field => [$min, $max]) {
        $key = var_export($field, true);
        $test = sprintf('    if ($data[%s] < %d || $data[%s] > %d) {', $key, $min, $key, $max);
        array_push($lines, $test, '        $errors[] = invalid(' . $key . ');', '    }');
    }
    return implode("\n", [...$lines, '    return $errors;', '};', '']);
}

function validator(string $mode, object $operation): Closure
{
    $ranges = describe($operation);
    switch ($mode) {
        case 'laravel':
        case 'symfony':
            require_once __DIR__ . '/peers.php';
            return peer($mode, $ranges);
        case 'interpreted':
            return static fn(array $data): array => applyRanges($data, describe($operation));
        case 'cached':
            return static fn(array $data): array => applyRanges($data, $ranges);
        case 'bound':
            $checks = [];
            foreach ($ranges as $field => [$min, $max]) {
                $checks[$field] = static fn(int $value): bool => $value >= $min && $value <= $max;
            }
            return static function (array $data) use ($checks): array {
                $errors = [];
                foreach ($checks as $field => $check) {
                    if (!$check($data[$field])) {
                        $errors[] = invalid($field);
                    }
                }
                return $errors;
            };
        case 'generated':
            $file = __DIR__ . '/generated.php';
            if (file_get_contents($file) !== emitValidator($ranges)) {
                throw new LogicException('Stale validator');
            }
            return require $file;
        case 'direct':
            return static function (array $d): array {
                $errors = [];
                if ($d['quantity'] < 1 || $d['quantity'] > 100) {
                    $errors[] = invalid('quantity');
                }
                if ($d['months'] < 1 || $d['months'] > 12) {
                    $errors[] = invalid('months');
                }
                if ($d['zone'] < 0 || $d['zone'] > 3) {
                    $errors[] = invalid('zone');
                }
                return $errors;
            };
        default:
            throw new LogicException('Unknown mode');
    }
}

function compose(string $mode, EstimateOrder $operation): Flow
{
    $check = validator($mode, $operation);
    $fields = array_keys(describe($operation));
    return new Flow(
        preparation: new Preparation(
            sanitize: static function (mixed $raw) use ($fields): ?array {
                if (!is_array($raw) || count($raw) !== count($fields)) {
                    return null;
                }
                foreach ($fields as $key) {
                    if (!is_int($raw[$key] ?? null)) {
                        return null;
                    }
                }
                return $raw;
            },
            validate: static fn(?array $data): array => $data === null
                ? [new PreparationError('input', 'shape', 'Invalid fields')] : $check($data),
            transform: static fn(array $data): array => $data,
            construct: static fn(array $data): Line => new Line(...$data),
        ),
        pipeline: new StatePipeline([Stage::data('estimate', $operation->handle(...))]),
        retention: RetentionPolicy::full(),
    );
}
