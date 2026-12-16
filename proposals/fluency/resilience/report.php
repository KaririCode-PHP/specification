<?php

declare(strict_types=1);

const METRICS = ['mean_us', 'p95_us', 'p99_us'];

function median(array $values): float
{
    sort($values, SORT_NUMERIC);
    $n = count($values);
    $mid = intdiv($n, 2);
    return $n % 2 === 1 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
}

function samples(string $path): array
{
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("Cannot open $path");
    }
    try {
        $header = ['pair', 'position', 'profile', 'n', ...METRICS];
        if (fgetcsv($stream, escape: '') !== $header) {
            throw new RuntimeException("Invalid CSV header: $path");
        }
        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
    } finally {
        fclose($stream);
    }

    $orders = match (count($rows)) {
        24 => [['direct', 'guarded'], ['guarded', 'direct']],
        36 => [
            ['direct', 'guarded', 'local'], ['direct', 'local', 'guarded'],
            ['guarded', 'direct', 'local'], ['guarded', 'local', 'direct'],
            ['local', 'direct', 'guarded'], ['local', 'guarded', 'direct'],
        ],
        default => throw new RuntimeException("Expected 12 blocks: $path"),
    };
    $profiles = $orders[0];
    $size = $rows[0][3] ?? '';
    $valid = count($profiles) === 2 ? ['500', '2500'] : ['500', '2500', '100000'];
    if (!in_array($size, $valid, true)) {
        throw new RuntimeException("Invalid batch size: $path");
    }

    $samples = array_fill_keys($profiles, []);
    foreach ($rows as $index => $row) {
        $block = intdiv($index, count($profiles));
        $pos = $index % count($profiles);
        $profile = $orders[$block % count($orders)][$pos];
        if (count($row) !== 7 || array_slice($row, 0, 4) !== [(string) ($block + 1), (string) ($pos + 1), $profile, $size]) {
            throw new RuntimeException("Invalid block, order or size at row " . ($index + 2) . ": $path");
        }
        $values = array_map(static function ($value): float {
            if (!is_numeric($value) || !is_finite($number = (float) $value) || $number <= 0) {
                throw new RuntimeException('Invalid duration');
            }
            return $number;
        }, array_slice($row, 4));
        if ($values[1] > $values[2]) {
            throw new RuntimeException("p95 exceeds p99: $path");
        }
        $samples[$profile][] = $values;
    }
    return [(int) $size, $samples];
}

function ratios(array $lhs, array $rhs, int $metric): array
{
    return array_map(static fn (array $a, array $b): float => 100 * ($a[$metric] / $b[$metric] - 1), $lhs, $rhs);
}

function report(string $path): void
{
    [$size, $samples] = samples($path);
    $comparison = isset($samples['local']);
    if ($comparison) {
        printf("%s: %d calls per batch, 12 blocks\n", $path, $size);
        echo "profile | median batch mean | median batch p95 | median batch p99 (µs)\n";
    }
    foreach ($samples as $profile => $batches) {
        printf("%s %.2f %.2f %.2f\n", $profile,
            median(array_column($batches, 0)), median(array_column($batches, 1)), median(array_column($batches, 2)));
    }
    if (!$comparison) {
        $r = ratios($samples['guarded'], $samples['direct'], 0);
        printf("paired mean change %% (min, median, max) %.2f %.2f %.2f\n", min($r), median($r), max($r));
        return;
    }
    foreach ([['guarded', 'direct'], ['local', 'direct'], ['local', 'guarded']] as [$profile, $baseline]) {
        foreach (METRICS as $index => $metric) {
            $r = ratios($samples[$profile], $samples[$baseline], $index);
            printf("%s/%s %s %% (min, median, max) %.2f %.2f %.2f\n",
                $profile, $baseline, $metric, min($r), median($r), max($r));
        }
    }
}

try {
    foreach (array_slice($argv, 1) ?: [__DIR__ . '/samples.csv'] as $path) {
        report($path);
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
