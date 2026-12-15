<?php

declare(strict_types=1);

namespace Shop;

final readonly class Subtotal
{
    public function __construct(public int $cents) {}
}
