<?php

declare(strict_types=1);

namespace Checkout;

use Billing\AddTax;
use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\{Stage, StatePipeline};
use KaririCode\Framework\State\RetentionPolicy;
use Pricing\Snapshot;

final readonly class Plan
{
    public Flow $flow;

    public function __construct(\Pricing\Catalog $catalog, public int $revision, AddTax $tax)
    {
        $prices = new Snapshot($catalog, $revision);
        $operation = new \EstimateOrder($prices->tariff);
        $this->flow = new Flow(
            preparation: \Orders\Prepare::make(),
            pipeline: new StatePipeline([
                Stage::data('estimate', $operation->handle(...)),
                Stage::data('tax', $tax->handle(...)),
            ]),
            retention: RetentionPolicy::full(),
        );
    }
}
