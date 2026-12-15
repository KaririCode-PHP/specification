<?php

declare(strict_types=1);

namespace Generated;

function Checkout(\Pricing\Catalog $catalog, int $revision, int $basisPoints): \Checkout\Plan
{
    return new \Checkout\Plan(catalog: $catalog, revision: $revision, tax: Billing($basisPoints));
}
