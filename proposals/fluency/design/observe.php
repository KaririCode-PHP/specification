<?php

declare(strict_types=1);

use Shop\{Basket, Shipping, Zone};

// Execute from the isolated bundle with no Composer or tool autoloaders.
foreach (glob(__DIR__ . '/Values/*.php') as $value) {
    require $value;
}
$run = require __DIR__ . '/plan.php';
$profile = $argv[1];
if (spl_autoload_functions() || function_exists('Shop\\shipping') !== ($profile === 'local')) {
    throw new LogicException('Unexpected runtime dependency');
}
$probe = $run(...match ($profile) {
    'pricing' => [new Basket(1250, 8)],
    'carrier' => [new Basket(1250, 8), new Shipping(350)],
    'local' => [new Basket(1250, 8), new Zone(750)],
});
if (($profile === 'pricing' ? $probe->cents : $probe->subtotal->cents) !== 10000) {
    throw new LogicException('Multi-unit subtotal');
}
for ($cents = 1; $cents <= 15000; ++$cents) {
    $basket = new Basket($cents, 1);
    if ($profile === 'pricing') {
        echo $run($basket)->cents, PHP_EOL;
        continue;
    }
    $source = $profile === 'local' ? new Zone(750) : new Shipping(350);
    $quote = $run($basket, $source);
    echo $quote->subtotal->cents, ',', $quote->shipping->cents, ',', $quote->totalCents, PHP_EOL;
}
