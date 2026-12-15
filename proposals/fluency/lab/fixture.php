<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Preparation\PreparationError;
use KaririCode\Framework\State\RetentionPolicy;
use KaririCode\PropertyInspector\Core\{ReflectionChangeApplier, ReflectionPropertyInspector};
use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Sanitizer\Core\{AttributeSanitizer, SanitizerEngine};
use KaririCode\Validator\Attribute\Validate;
use KaririCode\Validator\Core\{AttributeValidator, ValidatorEngine};

require __DIR__ . '/../ecosystem.php';
require __DIR__ . '/Composition.php';
require __DIR__ . '/Prepared.php';
require __DIR__ . '/Steps.php';

final readonly class Quantity
{
    public function __construct(public int $value) {}
}

final readonly class QuantityText
{
    public function __construct(
        #[Sanitize('trim')]
        #[Validate('required', ['pattern', ['pattern'=>'/\A[1-9][0-9]?\z/']])]
        public string $value,
    ) {}
}

final readonly class PrepareQuantity
{
    public function __construct(private AttributeSanitizer $sanitizer, private AttributeValidator $validator) {}

    public function sanitize(mixed $raw): QuantityText
    {
        $clean = $this->sanitizer->sanitize(new QuantityText(is_string($raw) ? $raw : ''))->object;
        if (!$clean instanceof QuantityText) {
            throw new \LogicException('Expected sanitized quantity');
        }
        return $clean;
    }

    /** @return list<PreparationError> */
    public function validate(QuantityText $clean): array
    {
        return $this->validator->validate($clean)->isValid() ? []
            : [new PreparationError(field: 'quantity', code: 'range', message: 'Expected 1 through 99.')];
    }

    public static function transform(QuantityText $clean): int
    {
        return (int) $clean->value;
    }

    public static function construct(int $value): Quantity
    {
        return new Quantity($value);
    }
}

final class Pricing
{
    public static function price(Quantity $quantity): int
    {
        return 1250 * $quantity->value;
    }

    public static function discount(int $cents): int
    {
        return $cents >= 10000 ? $cents - 500 : $cents;
    }

    /** @return array{cents: int} */
    public static function total(int $cents): array
    {
        return ['cents'=>$cents];
    }
}

$inspector = new ReflectionPropertyInspector();
$handler = new PrepareQuantity(
    new AttributeSanitizer(new SanitizerEngine(), $inspector, new ReflectionChangeApplier()),
    new AttributeValidator(new ValidatorEngine(), $inspector),
);
$prepared = new Prepared(
    sanitize: $handler->sanitize(...),
    validate: $handler->validate(...),
    transform: PrepareQuantity::transform(...),
    construct: PrepareQuantity::construct(...),
);
$input = $prepared->input;
$priceFn = Pricing::price(...);
$discountFn = Pricing::discount(...);
$totalFn = Pricing::total(...);
$retention = RetentionPolicy::full();
