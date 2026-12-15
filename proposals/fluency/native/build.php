<?php

declare(strict_types=1);

$start = hrtime(true);
require __DIR__ . '/compiler.php';
try {
    $rebuilt = compileGraph(inventory(), __DIR__ . '/generated');
    $ms = (hrtime(true) - $start) / 1e6;
    $peak = memory_get_peak_usage(true);
    echo json_encode(compact('rebuilt', 'ms', 'peak'), JSON_THROW_ON_ERROR) . "\n";
    if ($ms > 2000 || $peak > 64 * 1024 * 1024) {
        problem('budget', '2000ms', '64MiB');
    }
} catch (LogicException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
