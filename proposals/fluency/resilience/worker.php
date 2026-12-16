<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$policy = new Policy(
    dependency: 'checkout.wallet',
    retry: new Retry(attempts: 3, baseMs: 5, capMs: 20),
    deadlineMs: 150,
    capacity: 1,
    failures: 4,
    cooldownSeconds: 5,
    local: getenv('FL14_LOCAL') === '1',
);
while (($line = fgets(STDIN, 2049)) !== false) {
    [$mode, $payload] = json_decode($line, true, 3, JSON_THROW_ON_ERROR);
    $order = new Purchase($checkout, 'Bearer ' . getenv('FL13_TOKEN'), base64_decode($payload, true));
    try {
        $result = match ($mode) {
            'first' => $order->submit($policy),
            'recover' => $order->reconcile(),
        };
    } catch (RolledBackBusy) {
        $result = new Reply('exhausted');
    }
    echo $result->json(), PHP_EOL;
    flush();
}
