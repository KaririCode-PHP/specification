<?php

declare(strict_types=1);

require __DIR__ . '/Checkout.php';

// One credit per input. A broker invocation processes exactly one delivery.
if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['batch', 'delivery'], true)) {
    exit(64);
}
$batch = $argv[1] === 'batch';
if (!$batch) {
    $reply = $checkout->invoke('Bearer ' . getenv('FL13_TOKEN'), stream_get_contents(STDIN, Checkout::LIMIT + 1));
    echo $reply->json(), PHP_EOL;
    exit;
}
$remaining = 100;
while ($remaining-- > 0 && ($line = fgets(STDIN, Checkout::LIMIT + 3)) !== false) {
    $payload = str_ends_with($line, "\n") ? substr($line, 0, -1) : $line;
    $reply = $checkout->invoke('Bearer ' . getenv('FL13_TOKEN'), $payload);
    $record = $reply->json() . "\n";
    if (fwrite(STDOUT, $record) !== strlen($record) || !fflush(STDOUT)) {
        exit(74);
    }
    if (in_array($reply->status, ['oversize','denied','unavailable'], true)) {
        exit(75);
    }
}
if ($remaining < 0) {
    // The caller must resume from its last observed result, even on an exact page.
    exit(75);
}
