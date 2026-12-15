<?php

declare(strict_types=1);

namespace Shop;

function shipping(Subtotal $subtotal, Zone $zone): Shipping
{
    return new Shipping($subtotal->cents >= 10000 ? 0 : $zone->feeCents);
}
