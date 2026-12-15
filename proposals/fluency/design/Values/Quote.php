<?php

declare(strict_types=1);

namespace Shop;

final class Quote
{
    public function __construct(
        public readonly Subtotal $subtotal,
        public readonly Shipping $shipping,
    ) {}

    public int $totalCents {
        get => $this->subtotal->cents + $this->shipping->cents;
    }
}
