<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Adaptive\AdaptiveControl;
use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\Stage;
use KaririCode\Framework\Pipeline\StatePipeline;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\State\RetentionPolicy;
use Psr\Clock\ClockInterface;

// Experimental syntax only. No package autoload registration.
final readonly class Plan
{
    private function __construct(private Preparation $preparation) {}

    public static function from(Preparation $preparation): self
    {
        return new self($preparation);
    }

    public function through(Stage $first, Stage ...$rest): Ready
    {
        return new Ready($this->preparation, $first, ...array_values($rest));
    }
}

final readonly class Ready
{
    private StatePipeline $pipeline;

    public function __construct(private Preparation $preparation, Stage $first, Stage ...$rest)
    {
        $this->pipeline = new StatePipeline([$first, ...array_values($rest)]);
    }

    public function build(
        RetentionPolicy $retention,
        ?AdaptiveControl $control = null,
        ?ClockInterface $clock = null,
    ): Flow {
        return new Flow(
            preparation: $this->preparation,
            pipeline: $this->pipeline,
            retention: $retention,
            control: $control,
            clock: $clock,
        );
    }
}

// Control C keeps the same required arguments, with no intermediate builder.
function compose(Preparation $input, RetentionPolicy $retention, Stage $first, Stage ...$rest): Flow
{
    return new Flow(
        preparation: $input,
        pipeline: new StatePipeline([$first, ...array_values($rest)]),
        retention: $retention,
    );
}
