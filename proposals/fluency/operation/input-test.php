<?php

declare(strict_types=1);

require __DIR__ . '/operation.php';

$flow = prepare();
foreach (['0', 'LIVRO-1', str_repeat('Z', 32)] as $sku) {
    foreach ([1, 100] as $quantity) {
        $result = $flow->run(compact('quantity', 'sku'));
        [$command, $digest] = $result->run->state->data;
        if ($command->sku !== $sku || $command->quantity !== $quantity
            || $digest !== hash('sha256', "orders.create.v1\n$sku\n$quantity")) {
            throw new RuntimeException('Changed command identity');
        }
    }
}
$good = ['sku'=>'LIVRO-1', 'quantity'=>2];
$invalid = [null, [], true, ['tenant'=>'spoof'] + $good];
foreach (['', "A\n", 'a', ' A', str_repeat('A', 33), [], 1] as $sku) {
    $invalid[] = compact('sku') + $good;
}
foreach ([0, 101, '2', 2.0, false, null, []] as $quantity) {
    $invalid[] = compact('quantity') + $good;
}
foreach ($invalid as $raw) {
    $result = $flow->run($raw);
    if (!$result->isRejected() || $result->run !== null || $result->errors[0]->code !== 'invalid') {
        throw new RuntimeException('Invalid input reached state');
    }
}
echo "Order preparation and fingerprints passed\n";
