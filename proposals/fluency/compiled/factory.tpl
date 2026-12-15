<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};
use KaririCode\Framework\Preparation\{Preparation, PreparationError};
use KaririCode\Framework\State\RetentionPolicy;

return static function (Tariff $tariff): Flow {
    $operation = new EstimateOrder($tariff);
    return new Flow(
        preparation: new Preparation(
            sanitize: static fn(mixed $raw): ?array =>
                is_array($raw) && count($raw) === @COUNT@ && @SHAPE@ ? $raw : null,
            validate: static function (?array $data): array {
                if ($data === null) {
                    return [new PreparationError('input', 'shape', 'Invalid fields')];
                }
                $errors = [];
@RULES@
                return $errors;
            },
            transform: static fn(array $data): array => $data,
            construct: static fn(array $data): Line => new Line(@ARGS@),
        ),
        pipeline: new StatePipeline([Stage::data('estimate', $operation->handle(...))]),
        retention: RetentionPolicy::full(),
    );
};
