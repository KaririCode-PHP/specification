<?php

declare(strict_types=1);

use KaririCode\Validator\Attribute\Validate;

require __DIR__ . '/compile.php';
require __DIR__ . '/../signatures/Order.php';
require __DIR__ . '/../modular/Billing.php';

final readonly class MissingRule
{
    public function __construct(public int $x) {}
}

final readonly class InvertedRange
{
    public function __construct(#[Validate(['range', ['min'=>2, 'max'=>1]])] public int $x) {}
}

final readonly class NullableInput
{
    public function __construct(public ?int $x) {}
}

function rejects(string $code, Closure $action): void
{
    try {
        $action();
    } catch (LogicException $error) {
        if (json_decode($error->getMessage(), true)['code'] === $code) {
            return;
        }
        throw $error;
    }
    throw new RuntimeException("Expected $code");
}

$stages = require __DIR__ . '/quote.php';
rejects('field-contract', fn() => fields(MissingRule::class));
rejects('range', fn() => fields(InvertedRange::class));
rejects('type', fn() => fields(NullableInput::class));
rejects('stage-input', fn() => plan(array_reverse($stages)));
rejects('incomplete-quote', fn() => plan(['estimate'=>EstimateOrder::class]));
rejects('stage-binding', fn() => plan(['bad-name'=>EstimateOrder::class]));
rejects('stage-binding', fn() => plan(['extra'=>Line::class]));
echo "Seven invalid declarations rejected\n";
