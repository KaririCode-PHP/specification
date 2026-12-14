<?php

declare(strict_types=1);

// Trusted worker CLI. The lab owns exactly one destination.
if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['interrupt', 'reconcile'], true)) {
    exit(64);
}
$db = new PDO('pgsql:dbname=postgres');
$db->beginTransaction();
$event = $db->query('SELECT event FROM outbox WHERE NOT acknowledged ORDER BY event
    LIMIT 1 FOR UPDATE SKIP LOCKED')->fetchColumn();
if ($event === false) {
    $db->rollBack();
    echo 'idle';
    exit;
}
$insert = $db->prepare('INSERT INTO fulfillment VALUES (?) ON CONFLICT DO NOTHING');
$insert->execute([$event]);
$db->commit();
if ($argv[1] === 'interrupt') {
    exit(73);
}
$db->prepare('UPDATE outbox SET acknowledged=true WHERE event=?')->execute([$event]);
echo $insert->rowCount() ? 'applied' : 'reconciled';
