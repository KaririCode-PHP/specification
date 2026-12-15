<?php

declare(strict_types=1);

require_once __DIR__ . '/inputs.php';
if (quoteHashes() !== json_decode(file_get_contents(__DIR__ . '/generated/manifest.json'), true, flags: JSON_THROW_ON_ERROR)) {
    throw new LogicException('Stale quote artifact');
}
require_once getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';
require_once __DIR__ . '/../signatures/Order.php';
foreach (['Pricing', 'Billing', 'Adapters', 'Channels'] as $unit) {
    require_once __DIR__ . "/../modular/$unit.php";
}
foreach (['Prepare', 'Plan', 'Billing', 'Checkout', 'Channels'] as $unit) {
    require_once __DIR__ . "/generated/$unit.php";
}
