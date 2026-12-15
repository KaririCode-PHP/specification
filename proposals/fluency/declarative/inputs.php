<?php

declare(strict_types=1);

function quoteHashes(): array
{
    $files = ['quote.php', 'Plan.tpl', 'Prepare.tpl', 'compile.php', 'inputs.php',
        '../native/compiler.php', '../native/scan.php', '../signatures/Order.php',
        '../modular/Pricing.php', '../modular/Adapters.php', '../modular/Billing.php', '../modular/Channels.php'];
    foreach (['Tariff', 'Line', 'EstimateOrder', 'Estimate'] as $type) {
        $files[] = "../signatures/Orders/$type.php";
    }
    foreach (['Prepare', 'Plan', 'Billing', 'Checkout', 'Channels'] as $name) {
        $files[] = "generated/$name.php";
    }
    $files[] = 'lock';
    $hashes = [];
    foreach ($files as $name) {
        $path = $name === 'lock' ? getenv('EXAMPLES') . '/framework-orders/composer.lock' : __DIR__ . "/$name";
        if (!is_file($path) || !($hashes[$name] = hash_file('sha256', $path))) {
            throw new LogicException("Missing input $name");
        }
    }
    return $hashes;
}
