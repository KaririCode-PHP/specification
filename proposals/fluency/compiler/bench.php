<?php

declare(strict_types=1);

require __DIR__ . '/verify.php';

$catalog = new Infrastructure\Memory([1=>1250]);
$paths = [
    'manual'=>static fn() => new Channels\EstimateEndpoint(
        new Checkout\Plan($catalog, 1, new Billing\AddTax(750)),
    ),
    'generated'=>static fn() => Generated\Channels($catalog, 1, 750),
];
foreach ($paths as $make) {
    $make();
}
for ($round = 0; $round < 12; ++$round) {
    foreach ($paths as $name => $make) {
        $start = hrtime(true);
        for ($i = 0; $i < 100; ++$i) {
            $make();
        }
        $samples[$name][] = (hrtime(true) - $start) / 100;
    }
    $paths = array_reverse($paths, true);
}
foreach ($samples as $name => $values) {
    echo $name . ' ' . json_encode($values) . PHP_EOL;
    sort($values);
    echo ($values[5] + $values[6]) / 2 . " ns\n";
}
