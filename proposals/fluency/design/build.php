<?php

declare(strict_types=1);

require __DIR__ . '/compile.php';

$profiles = [
    'local' => ['Quote', ['Basket', 'Zone'], ['Checkout/quote.php', 'Delivery/shipping.php', 'Pricing/subtotal.php']],
    'carrier' => ['Quote', ['Basket', 'Shipping'], ['Checkout/quote.php', 'Pricing/subtotal.php']],
    'pricing' => ['Subtotal', ['Basket'], ['Pricing/subtotal.php']],
];
[$goal, $inputs, $paths] = $profiles[$argv[1] ?? ''] ?? throw new DomainException('Expected local, carrier or pricing');
$files = [];
foreach ($paths as $path) {
    $files[$path] = file_get_contents(__DIR__ . '/' . $path);
}
$plan = plan($goal, $inputs, $files);
if (class_exists(Shop\Quote::class, false) || function_exists('Shop\\shipping')) {
    throw new LogicException('Domain loaded at build time');
}
if ($goal === 'Quote') {
    $plan['projection'] = totalProjection(file_get_contents(__DIR__ . '/Values/Quote.php'));
}
if (($argv[2] ?? '') === 'why') {
    if (isset($plan['projection'])) {
        $view = $plan['projection'];
        echo $view['property'], ' = ', implode(' + ', $view['reads']), "  {$view['source']}#L{$view['line']}\n";
    }
    foreach (array_reverse($plan['steps']) as $step) {
        echo $step['output'], ' <- ', implode(', ', $step['inputs']), "  {$step['source']}#L{$step['line']}\n";
        if ($step['reads']) {
            echo '  reads ', implode(', ', $step['reads']), PHP_EOL;
        }
    }
    echo 'Supplied by the caller: ', implode(', ', $inputs), PHP_EOL;
} elseif (($argv[2] ?? '') === 'json') {
    echo json_encode($plan, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
} else {
    echo emitPlan($plan);
}
