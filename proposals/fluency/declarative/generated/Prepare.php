<?php

declare(strict_types=1);

namespace Orders;

use KaririCode\Framework\Preparation\{Preparation, PreparationError};

final class Prepare
{
    public static function make(): Preparation
    {
        return new Preparation(
            sanitize: static fn(mixed $raw): ?array =>
                is_array($raw) && count($raw) === 3
                && is_int($raw['quantity'] ?? null)
                && is_int($raw['months'] ?? null)
                && is_int($raw['zone'] ?? null) ? $raw : null,
            validate: static function (?array $data): array {
                if ($data === null) {
                    return [new PreparationError('input', 'shape', 'Invalid fields')];
                }
                $errors = [];
                if ($data['quantity'] < 1 || $data['quantity'] > 100) {
                    $errors[] = new PreparationError('quantity', 'range', 'Out of range');
                }
                if ($data['months'] < 1 || $data['months'] > 12) {
                    $errors[] = new PreparationError('months', 'range', 'Out of range');
                }
                if ($data['zone'] < 0 || $data['zone'] > 3) {
                    $errors[] = new PreparationError('zone', 'range', 'Out of range');
                }
                return $errors;
            },
            transform: static fn(array $data): array => $data,
            construct: static fn(array $data): \Line => new \Line(quantity: $data['quantity'], months: $data['months'], zone: $data['zone']),
        );
    }
}
