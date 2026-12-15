<?php

declare(strict_types=1);

namespace Shop;

final readonly class Shipping
{
    public function __construct(public int $cents) {}
}
