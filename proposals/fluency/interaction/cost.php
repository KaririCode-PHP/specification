<?php

declare(strict_types=1);

require getenv('EXAMPLES') . '/transports/vendor/autoload.php';
require __DIR__ . '/read.php';
require __DIR__ . '/projection.php';

$id = $argv[1];
$reads = [
    'direct' => static fn() => snapshot('Bearer alpha', $id),
    'graphql' => static fn() => project('Bearer alpha', ['id' => $id])['data']['order'],
];
$expected = ['id' => $id, 'total' => 2500, 'phase' => 'accepted'];
$ratios = [];
for ($i = -2; $i < 21; ++$i) {
    foreach ($i % 2 ? $reads : array_reverse($reads) as $name => $read) {
        $start = hrtime(true);
        for ($j = 0; $j < 5; ++$j) {
            if ($read() !== $expected) {
                throw new RuntimeException('Projection mismatch');
            }
        }
        $time[$name] = (hrtime(true) - $start) / 5000;
    }
    if ($i >= 0) {
        $ratios[] = 100 * ($time['graphql'] / $time['direct'] - 1);
        printf("block=%d direct_us=%.2f graphql_us=%.2f\n", $i, $time['direct'], $time['graphql']);
    }
}
sort($ratios);
printf("median paired change %+.2f%%\n", $ratios[10]);
