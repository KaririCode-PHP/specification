<?php

declare(strict_types=1);

$start = hrtime(true);
require __DIR__ . '/compile.php';
try {
    if (!is_dir(__DIR__ . "/generated")) { mkdir(__DIR__ . "/generated"); }
    $rebuilt = compileQuote(__DIR__ . '/generated');
    require __DIR__ . "/inputs.php";
    $manifest = __DIR__ . "/generated/manifest.json";
    $json = json_encode(quoteHashes(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
    if ((!is_file($manifest) || file_get_contents($manifest) !== $json)
        && file_put_contents($manifest, $json) !== strlen($json)) {
        problem("write", "manifest");
    }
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
