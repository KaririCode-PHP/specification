<?php

declare(strict_types=1);

require __DIR__ . '/../modular/compose.php';
require __DIR__ . '/../modular/Adapters.php';
require __DIR__ . '/../modular/Channels.php';
require ($factories ?? __DIR__ . '/generated') . '/Billing.php';
require ($factories ?? __DIR__ . '/generated') . '/Checkout.php';
require ($factories ?? __DIR__ . '/generated') . '/Channels.php';

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE prices (revision INTEGER PRIMARY KEY, cents INTEGER NOT NULL)');
$db->exec('INSERT INTO prices VALUES (1,1250),(2,1500)');
$count = 0;
foreach ([new Infrastructure\Memory([1=>1250, 2=>1500]), new Infrastructure\Sqlite($db)] as $catalog) {
    foreach ([1, 2] as $revision) {
        foreach ([0, 750, 10000] as $rate) {
            $manual = new Channels\EstimateEndpoint(
                new Checkout\Plan($catalog, $revision, new Billing\AddTax($rate)),
            );
            $generated = Generated\Channels($catalog, $revision, $rate);
            foreach ([0, 1, 2, 100, 101] as $quantity) {
                foreach ([0, 1, 3, 12, 13] as $months) {
                    foreach ([-1, 0, 1, 3, 4] as $zone) {
                        $json = json_encode(compact('zone', 'months', 'quantity'), JSON_THROW_ON_ERROR);
                        $args = ["$quantity", "$months", "$zone"];
                        if ($manual->http($json) !== $generated->http($json)
                            || $manual->cli($args) !== $generated->cli($args)) {
                            throw new RuntimeException("Mismatch at $json, revision $revision, rate $rate");
                        }
                        ++$count;
                    }
                }
            }
        }
    }
}
echo "$count paired HTTP and CLI cases passed\n";
