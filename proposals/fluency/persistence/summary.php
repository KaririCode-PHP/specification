<?php

declare(strict_types=1);

use function KaririCode\Fluency\Measurements\{duration, median, readCsv};

require __DIR__ . '/../measurements.php';

try {
    $rows = readCsv($argv[1] ?? __DIR__ . '/samples.csv', ['case', 'block', 'adapter', 'us']);
    if (count($rows) !== 144) {
        throw new RuntimeException('Expected 144 timing observations');
    }
    $cases = ['create', 'replay', 'read'];
    $times = [];
    foreach ($rows as [$case, $block, $adapter, $time]) {
        if (!in_array($case, $cases, true) || !ctype_digit($block ?? '') || (int) $block > 23 ||
            !in_array($adapter, ['pdo', 'database'], true) || isset($times[$case][(int) $block][$adapter])) {
            throw new RuntimeException('Unknown or duplicate timing observation');
        }
        $times[$case][(int) $block][$adapter] = duration($time);
    }
    foreach ($cases as $case) {
        $pdo = $database = $ratios = [];
        for ($i = 0; $i < 24; ++$i) {
            $a = $times[$case][$i]['pdo'] ?? throw new RuntimeException('Missing PDO sample');
            $b = $times[$case][$i]['database'] ?? throw new RuntimeException('Missing Database sample');
            $pdo[] = $a;
            $database[] = $b;
            $ratios[] = 100 * ($b / $a - 1);
        }
        printf("%s PDO %.1f us Database %.1f us paired %+.2f%%\n",
            $case, median($pdo), median($database), median($ratios));
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
