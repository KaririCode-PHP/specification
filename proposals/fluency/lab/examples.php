<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\StatePipeline;
use KaririCode\Framework\Pipeline\Stage;

// Each closure contains exactly one measured expression.
return [
    'explicit' => static fn() => new Flow(
        preparation: $input,
        pipeline: new StatePipeline([
            Stage::data('price', $priceFn),
            Stage::data('discount', $discountFn),
            Stage::data('total', $totalFn),
        ]),
        retention: $retention,
    ),
    'staged' => static fn() => Plan::from($input)
        ->through(
            Stage::data('price', $priceFn),
            Stage::data('discount', $discountFn),
            Stage::data('total', $totalFn),
        )
        ->build($retention),
    'factory' => static fn() => compose(
        input: $input,
        retention: $retention,
        first: Stage::data('price', $priceFn),
        discount: Stage::data('discount', $discountFn),
        total: Stage::data('total', $totalFn),
    ),
    'typed' => static fn() => $prepared
        ->first('price', $priceFn)
        ->then('discount', $discountFn)
        ->then('total', $totalFn)
        ->build($retention),
];
