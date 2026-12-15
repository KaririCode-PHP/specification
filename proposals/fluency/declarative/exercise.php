<?php

declare(strict_types=1);

if ($argv[1] === 'FL09') {
    require __DIR__ . '/../modular/compose.php';
    require __DIR__ . '/../modular/Adapters.php';
    require __DIR__ . '/../modular/Channels.php';
    foreach (['Billing', 'Checkout', 'Channels'] as $unit) {
        require __DIR__ . "/../native/generated/$unit.php";
    }
} elseif ($argv[1] === 'FL10') {
    require __DIR__ . '/runtime.php';
} else {
    throw new LogicException('Unknown profile');
}

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE prices (revision INTEGER PRIMARY KEY, cents INTEGER NOT NULL)');
$db->exec('INSERT INTO prices VALUES (1,1250),(2,1500)');
foreach ([new Infrastructure\Memory([1=>1250, 2=>1500]), new Infrastructure\Sqlite($db)] as $catalog) {
    foreach ([1, 2] as $revision) {
        foreach ([0, 750, 10000] as $rate) {
            $endpoint = Generated\Channels($catalog, $revision, $rate);
            $flow = Generated\Checkout($catalog, $revision, $rate)->flow;
            foreach ([0, 1, 2, 100, 101] as $quantity) {
                foreach ([0, 1, 3, 12, 13] as $months) {
                    foreach ([-1, 0, 1, 3, 4] as $zone) {
                        $line = compact('zone', 'months', 'quantity');
                        $result = $flow->run($line, ['revision'=>$revision]);
                        $run = $result->run;
                        $state = $run?->state;
                        if ($state && !$state->hasIntactHistory()) {
                            throw new RuntimeException('Broken history');
                        }
                        echo json_encode([
                            $endpoint->http(json_encode($line, JSON_THROW_ON_ERROR)),
                            $endpoint->cli(["$quantity", "$months", "$zone"]),
                            $state?->hash, $state?->version, $state?->metadata, count($state?->history ?? []),
                            array_column($run?->stages ?? [], 'stage'), serialize($result->errors),
                        ], JSON_THROW_ON_ERROR), "\n";
                    }
                }
            }
            foreach (['{', 'null', '{}', '{"quantity":"1","zone":0,"months":1}',
                '{"quantity":1,"zone":0,"months":1,"revision":2}'] as $body) {
                echo json_encode($endpoint->http($body), JSON_THROW_ON_ERROR), "\n";
            }
        }
    }
}
