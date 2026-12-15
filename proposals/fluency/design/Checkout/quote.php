<?php

declare(strict_types=1);

namespace Shop;

function quote(Subtotal $subtotal, Shipping $shipping): Quote
{
    return new Quote($subtotal, $shipping);
}
