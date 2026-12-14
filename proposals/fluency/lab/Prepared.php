<?php

declare(strict_types=1);

namespace FluencyLab;

use Closure;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\Preparation\PreparationError;

/**
 * Experimental direct-value subset. Existing wrapped results use Preparation.
 *
 * @template Clean
 * @template Normal
 * @template T
 */
final readonly class Prepared
{
    public Preparation $input;

    /**
     * @param Closure(mixed): Clean $sanitize
     * @param Closure(Clean): list<PreparationError> $validate
     * @param Closure(Clean): Normal $transform
     * @param Closure(Normal): T $construct
     */
    public function __construct(Closure $sanitize, Closure $validate, Closure $transform, Closure $construct)
    {
        $this->input = new Preparation(
            sanitize: $sanitize,
            validate: $validate,
            transform: $transform,
            construct: $construct,
        );
    }

    /**
     * @template U
     * @param Closure(T): U $step
     * @return Steps<T, U>
     */
    public function first(string $name, Closure $step): Steps
    {
        return Steps::first(source: $this, name: $name, step: $step);
    }
}
