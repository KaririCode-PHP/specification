<?php

declare(strict_types=1);

namespace Shop;

function subtotal(Basket $basket): Subtotal
{
    return new Subtotal($basket->unitCents * $basket->quantity);
}
