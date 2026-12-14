<?php

declare(strict_types=1);

namespace FluencyLab;

use Closure;
use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\State\RetentionPolicy;
use KaririCode\Framework\Pipeline\Stage;

/**
 * Bind the original input to a persistent chain of typed transformations.
 *
 * @template In
 * @template T
 */
final readonly class Steps
{
    /**
     * @param self<*, *>|null $previous
     * @param Closure(In): T $step
     */
    private function __construct(
        private Preparation $input,
        private ?self $previous,
        private string $name,
        private Closure $step,
    ) {}

    /**
     * @template A
     * @template B
     * @param Prepared<*, *, A> $source
     * @param Closure(A): B $step
     * @return self<A, B>
     */
    public static function first(Prepared $source, string $name, Closure $step): self
    {
        return new self(input: $source->input, previous: null, name: $name, step: $step);
    }

    /**
     * @template U
     * @param Closure(T): U $step
     * @return self<T, U>
     */
    public function then(string $name, Closure $step): self
    {
        return new self(input: $this->input, previous: $this, name: $name, step: $step);
    }

    public function build(RetentionPolicy $retention): Flow
    {
        $cursor = $this;
        $reversed = [];
        do {
            $reversed[] = Stage::data($cursor->name, $cursor->step);
            $cursor = $cursor->previous;
        } while ($cursor !== null);

        return Plan::from($this->input)->through(...array_reverse($reversed))->build($retention);
    }
}
