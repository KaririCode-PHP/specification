<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\Stage;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\State\RetentionPolicy;

function valid(Preparation $input, RetentionPolicy $retention): Flow
{
    return Plan::from($input)->through(Stage::data('price', static fn(int $i): int => $i))->build($retention);
}

function invalid(Preparation $input, Stage $price, RetentionPolicy $retention): void
{
    $plan = Plan::from($input);
    $plan->build($retention); // expect method.notFound
    $plan->through(); // expect arguments.count
    $plan->through('price'); // expect argument.type
    $ready = $plan->through($price);
    $ready->run('1'); // expect method.notFound
    $ready->build(); // expect arguments.count
    $ready->build($retention)->through($price); // expect method.notFound
}

function typed(): void
{
    $source = new Prepared(
        sanitize: static fn(mixed $s): string => is_string($s) ? trim($s) : '',
        validate: static fn(string $s): array => [],
        transform: static fn(string $s): int => (int) $s,
        construct: static fn(int $i): int => $i,
    );
    $priced = $source->first('ok', static fn(int $i): int => $i * 1250);
    $priced->then('receipt', static fn(int $n): string => (string) $n)->build(RetentionPolicy::full());
    $priced->then('receipt', static fn(\DateTimeImmutable $d): string => $d->format('Y')); // expect argument.type
    $source->first('wrong', static fn(\DateTimeImmutable $d): string => $d->format('Y')); // expect argument.type
}
