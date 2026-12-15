<?php

declare(strict_types=1);

require __DIR__ . '/../protocols/Checkout.php';
foreach (['DATABASE', 'BREAKER'] as $component) {
    $loader = require getenv($component) . '/vendor/autoload.php';
    $loader->unregister();
    $loader->register(false);
}
require __DIR__ . '/Policy.php';
require __DIR__ . '/Purchase.php';
