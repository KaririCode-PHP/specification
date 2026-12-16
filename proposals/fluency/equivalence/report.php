<?php

declare(strict_types=1);

use function KaririCode\Fluency\Measurements\{duration, median, readCsv};

require __DIR__ . '/../measurements.php';

try {
    $rows = readCsv($argv[1] ?? __DIR__ . '/samples.csv',
        ['round', 'position', 'adapter', 'iterations', 'mean_us', 'p95_us', 'p99_us']);
    if (count($rows) !== 36) {
        throw new RuntimeException('Expected 36 batches');
    }
    $profiles = ['memory', 'sqlite', 'postgres'];
    $samples = array_fill_keys($profiles, []);
    $rounds = [];
    foreach ($rows as [$round, $position, $adapter, $iterations, $mean, $p95, $p99]) {
        if (!ctype_digit($round ?? '') || (int) $round < 1 || (int) $round > 12 ||
            !isset($samples[$adapter]) || $iterations !== '500') {
            throw new RuntimeException('Invalid adapter or batch');
        }
        $r = (int) $round;
        if ($position !== (string) (count($rounds[$r] ?? []) + 1)) {
            throw new RuntimeException('Invalid position within round');
        }
        $values = [duration($mean), duration($p95), duration($p99)];
        if ($values[1] > $values[2]) {
            throw new RuntimeException('p95 exceeds p99');
        }
        $rounds[$r][] = $adapter;
        $samples[$adapter][] = $values;
    }
    $orders = [];
    foreach ($rounds as $order) {
        if (count($order) !== 3 || count(array_unique($order)) !== 3) {
            throw new RuntimeException('Incomplete or unmatched round');
        }
        $key = implode(',', $order);
        $orders[$key] = ($orders[$key] ?? 0) + 1;
    }
    if (count($rounds) !== 12 || count($orders) !== 6 || array_unique(array_values($orders)) !== [2]) {
        throw new RuntimeException('Unbalanced profile order');
    }
    foreach ($samples as $adapter => $batches) {
        printf("%s %.2f %.2f %.2f\n", $adapter, median(array_column($batches, 0)),
            median(array_column($batches, 1)), median(array_column($batches, 2)));
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
