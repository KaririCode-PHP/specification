<?php

declare(strict_types=1);

namespace Checkout;

use Billing\AddTax;
use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};
use Pricing\Snapshot;

require_once __DIR__ . '/../compiled/boot.php';
require_once __DIR__ . '/Pricing.php';
require_once __DIR__ . '/Billing.php';

final readonly class Plan
{
    public Flow $flow;

    public function __construct(\Pricing\Catalog $catalog, public int $revision, AddTax $tax)
    {
        $factory = \boot('compiled');
        $prices = new Snapshot($catalog, $revision);
        $orders = $factory($prices->tariff);
        $this->flow = new Flow(
            preparation: $orders->preparation,
            pipeline: new StatePipeline([
                ...$orders->pipeline->stages,
                Stage::data('tax', $tax->handle(...)),
            ]),
            retention: $orders->retention,
        );
    }
}
