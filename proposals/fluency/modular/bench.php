<?php

declare(strict_types=1);

use Billing\AddTax;
use Checkout\Plan;
use Infrastructure\{Memory, Sqlite};
use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};

require __DIR__ . '/compose.php';
require __DIR__ . '/Adapters.php';

$tax = new AddTax(750);
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE prices (revision INTEGER PRIMARY KEY, cents INTEGER NOT NULL)');
$db->exec('INSERT INTO prices VALUES (1,1250)');
$flows = [];
foreach (['memory'=>new Memory([1=>1250]), 'sqlite'=>new Sqlite($db)] as $mode => $catalog) {
    $flows[$mode] = (new Plan($catalog, 1, $tax))->flow;
}
$base = boot('cached')(new Tariff(1250));
$flows['cached'] = new Flow(
    preparation: $base->preparation,
    pipeline: new StatePipeline([...$base->pipeline->stages, Stage::data('tax', $tax->handle(...))]),
    retention: $base->retention,
);

function measure(Flow $flow): float
{
    $good = ['quantity'=>2, 'months'=>3, 'zone'=>1];
    $bad = ['quantity'=>0, 'zone'=>4] + $good;
    $start = hrtime(true);
    for ($i = 0; $i < 5000; ++$i) {
        $result = $flow->run($i % 5 ? $good : $bad, ['revision'=>1]);
        if ($i % 5 ? $result->run->state->data->taxCents !== 581 : !$result->isRejected()) {
            throw new RuntimeException('Incorrect quote');
        }
    }
    return (hrtime(true) - $start) / 5000;
}

echo "round,mode,ns\n";
foreach ($flows as $flow) {
    measure($flow);
}
for ($round = 0; $round < 12; ++$round) {
    foreach ($flows as $mode => $flow) {
        echo "$round,$mode," . measure($flow) . "\n";
    }
    $first = array_key_first($flows);
    $flows[$first] = array_shift($flows);
}
