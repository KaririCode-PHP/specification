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
                is_array($raw) && count($raw) === @COUNT@
                && @SHAPE@ ? $raw : null,
            validate: static function (?array $data): array {
                if ($data === null) {
                    return [new PreparationError('input', 'shape', 'Invalid fields')];
                }
                $errors = [];
@RULES@
                return $errors;
            },
            transform: static fn(array $data): array => $data,
            construct: static fn(array $data): \Line => new \Line(@ARGS@),
        );
    }
}
