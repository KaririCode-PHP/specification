<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Preparation\PreparationError;
use KaririCode\Framework\State\RetentionPolicy;

require getenv('FRAMEWORK') . '/vendor/autoload.php';
require __DIR__ . '/Composition.php';
require __DIR__ . '/Prepared.php';
require __DIR__ . '/Steps.php';

final readonly class Quantity
{
    public function __construct(public int $value) {}
}

$prepared = new Prepared(
    sanitize: static fn(mixed $v): string => is_string($v) ? trim($v) : '',
    validate: static fn(string $v): array => preg_match('/\A[1-9][0-9]?\z/', $v) === 1
        ? [] : [new PreparationError(field: 'quantity', code: 'range', message: 'Expected 1 through 99.')],
    transform: static fn(string $v): int => (int) $v,
    construct: static fn(int $v): Quantity => new Quantity($v),
);
$input = $prepared->input;
$priceFn = static fn(Quantity $q): int => 1250 * $q->value;
$discountFn = static fn(int $n): int => $n >= 10000 ? $n - 500 : $n;
$totalFn = static fn(int $n): array => ['cents' => $n];
$retention = RetentionPolicy::full();
