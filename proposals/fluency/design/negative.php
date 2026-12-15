<?php

declare(strict_types=1);

require __DIR__ . '/compile.php';

function reject(string $reason, array $files, array $inputs = ['Basket', 'Zone']): void
{
    try {
        plan('Quote', $inputs, $files);
    } catch (DomainException $e) {
        if (str_starts_with($e->getMessage(), $reason)) {
            echo $e->getMessage(), PHP_EOL;
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Expected rejection for $reason");
}

$price = file_get_contents(__DIR__ . '/Pricing/subtotal.php');
$ship = file_get_contents(__DIR__ . '/Delivery/shipping.php');
$end = file_get_contents(__DIR__ . '/Checkout/quote.php');
$partial = ['price' => $price, 'end' => $end];
$all = $partial + ['ship' => $ship];
reject('Missing Quote -> Shipping', $partial);
reject('Unused input Zone', $partial, ['Basket', 'Zone', 'Shipping']);
reject('Ambiguous producer for Shipping', $all, ['Basket', 'Shipping']);
reject('Ambiguous producer for Shipping', $all + ['other' => str_replace('shipping(', 'second(', $ship)]);
reject('Cycle Quote -> Shipping -> Quote', $partial + ['ship' => str_replace('Subtotal $subtotal', 'Quote $subtotal', $ship)]);
reject('Unsupported expression', $partial + ['ship' => str_replace('10000', 'time()', $ship)]);
reject('Expected one known value type', $partial + ['ship' => str_replace('Zone $zone', '?Zone $zone', $ship)]);
reject('Ambiguous parameter', $partial + ['ship' => str_replace('Zone $zone', 'Subtotal $zone', $ship)]);

// A rule that stops reading location must also drop it from the active boundary.
$flat = <<<'SOURCE'
<?php
declare(strict_types=1);
namespace Shop;
function shipping(Subtotal $subtotal): Shipping
{
    return new Shipping($subtotal->cents >= 10000 ? 0 : 500);
}
SOURCE;
reject('Unused input Zone', $partial + ['ship' => $flat]);
$smaller = plan('Quote', ['Basket'], $partial + ['ship' => $flat]);
if (str_contains(emitPlan($smaller), 'Zone')) {
    throw new LogicException('Zone survived the smaller contract');
}
