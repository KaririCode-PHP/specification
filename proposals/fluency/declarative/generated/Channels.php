<?php

declare(strict_types=1);

namespace Generated;

function Channels(\Pricing\Catalog $catalog, int $revision, int $basisPoints): \Channels\EstimateEndpoint
{
    return new \Channels\EstimateEndpoint(plan: Checkout($catalog, $revision, $basisPoints));
}
