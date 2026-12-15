<?php

declare(strict_types=1);

namespace Shop;

final readonly class Basket
{
    public function __construct(public int $unitCents, public int $quantity) {}
}
