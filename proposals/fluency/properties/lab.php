<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};
use KaririCode\Framework\Preparation\{Preparation, PreparationError};
use KaririCode\Framework\State\RetentionPolicy;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Validator\Attribute\Validate;
use KaririCode\Validator\Core\{AttributeValidator, ValidatorEngine};

require __DIR__ . '/QuoteOrder.php';
require getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';

final readonly class Fields
{
    public function __construct(
        #[Validate(['range', ['min' => Quantity::MIN, 'max' => Quantity::MAX]])]
        public int $quantity,
    ) {}
}

function bindRange(array $rules): Closure
{
    if (count($rules) !== 1 || ($rules[0][0] ?? null) !== 'range'
        || count($rules[0]) !== 2 || !is_array($rules[0][1] ?? null)) {
        throw new LogicException('Unsupported rule');
    }
    $bounds = $rules[0][1];
    if (count($bounds) !== 2 || ($bounds['min'] ?? null) !== Quantity::MIN
        || ($bounds['max'] ?? null) !== Quantity::MAX) {
        throw new LogicException('Incompatible bounds');
    }
    ['min' => $min, 'max' => $max] = $bounds;
    return static fn(Fields $v): bool => $v->quantity >= $min && $v->quantity <= $max;
}

function validatorFor(string $profile): Closure
{
    switch ($profile) {
        case 'php':
            return static fn(Fields $v): bool => $v->quantity >= Quantity::MIN && $v->quantity <= Quantity::MAX;
        case 'bound':
            $property = new ReflectionProperty(Fields::class, 'quantity');
            $attributes = $property->getAttributes(Validate::class);
            if (count($attributes) !== 1) {
                throw new LogicException('Expected a single validation attribute');
            }
            return bindRange($attributes[0]->newInstance()->rules);
        case 'inspector':
            $validator = new AttributeValidator(new ValidatorEngine(), new ReflectionPropertyInspector());
            return static fn(Fields $v): bool => $validator->validate($v)->isValid();
        case 'symfony':
            require __DIR__ . '/peer/vendor/autoload.php';
            $validator = Symfony\Component\Validator\Validation::createValidator();
            $range = new Symfony\Component\Validator\Constraints\Range(min: Quantity::MIN, max: Quantity::MAX);
            return static fn(Fields $v): bool => count($validator->validate($v->quantity, $range)) === 0;
        case 'laravel':
            require getenv('EXAMPLES') . '/comparison/vendor/autoload.php';
            $factory = new Illuminate\Validation\Factory(new Illuminate\Translation\Translator(
                new Illuminate\Translation\ArrayLoader(), 'en',
            ));
            $rules = ['quantity' => ['numeric', 'between:' . Quantity::MIN . ',' . Quantity::MAX]];
            return static fn(Fields $v): bool => $factory->make(['quantity' => $v->quantity], $rules)->passes();
        default:
            throw new LogicException('Unknown profile');
    }
}

function flowFor(Closure $valid): Flow
{
    $operation = new QuoteOrder();
    return new Flow(
        preparation: new Preparation(
            sanitize: static fn(mixed $raw): ?Fields => is_array($raw) && count($raw) === 1
                && is_int($raw['quantity'] ?? null) ? new Fields($raw['quantity']) : null,
            validate: static fn(?Fields $v): array => $v === null
                ? [new PreparationError('quantity', 'shape', 'Expected one integer field')]
                : ($valid($v) ? [] : [new PreparationError('quantity', 'range', 'Invalid quantity')]),
            transform: static fn(Fields $v): Quantity => new Quantity($v->quantity),
            construct: static fn(Quantity $quantity): QuoteInput => new QuoteInput($quantity),
        ),
        pipeline: new StatePipeline([Stage::data('quote', $operation->handle(...))]),
        retention: RetentionPolicy::full(),
    );
}
