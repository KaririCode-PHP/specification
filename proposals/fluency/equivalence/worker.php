<?php

declare(strict_types=1);

use FieldGuide\Commerce\{PriceBasket, Settle};
use FieldGuide\Flows;
use FieldGuide\Telemetry\{Classify, Record};
use FieldGuide\Workspace\RenameProject;
use Fluency\Equivalence\PostgresWallet;
use KaririCode\Framework\Exception\FlowException;

require __DIR__ . '/profiles.php';
require __DIR__ . '/PostgresWallet.php';

[, $schema, $task] = $argv;
$db = session($schema);
echo $db->executeQuery('SELECT pg_backend_pid()')->fetchOne(), "\n";
flush();
[$flow, $input] = match ($task) {
    'rename' => [
        Flows::workspace(new RenameProject(new PgProjects($db), 'south', 'leo')),
        ['project'=>7, 'version'=>2, 'slug'=>'Blocked'],
    ],
    'sample' => [
        Flows::telemetry(new Classify(800), new Record(new PgJournal($db), 'race')),
        ['sequence'=>1, 'tenthsC'=>800],
    ],
    'purchase', 'lose-response' => [
        Flows::checkout(new PriceBasket(['BOOK'=>1250]), new Settle(new PostgresWallet($db), 'ana')),
        ['request'=>'recover', 'sku'=>'BOOK', 'units'=>2],
    ],
};
try {
    $decision = $flow->run($input)->run->state->data;
} catch (FlowException $failure) {
    $cause = $failure;
    while ($cause->getPrevious() !== null) {
        $cause = $cause->getPrevious();
    }
    if ($task !== 'lose-response' || (string) $cause->getCode() !== '23514'
        || !str_contains($cause->getMessage(), 'FL12 deferred receipt failure')) {
        throw $failure;
    }
}
if ($task !== 'lose-response') {
    echo json_encode([$decision->status, $decision->value], JSON_THROW_ON_ERROR);
}
