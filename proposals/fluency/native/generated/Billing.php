<?php

declare(strict_types=1);

namespace Generated;

function Billing(int $basisPoints): \Billing\AddTax
{
    return new \Billing\AddTax(basisPoints: $basisPoints);
}
