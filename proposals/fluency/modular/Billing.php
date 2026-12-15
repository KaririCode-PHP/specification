<?php

declare(strict_types=1);

namespace Billing;

final readonly class Quote
{
    public function __construct(public int $netCents, public int $taxCents) {}
}

final readonly class AddTax
{
    public function __construct(private int $basisPoints)
    {
        if ($basisPoints < 0 || $basisPoints > 10000) {
            throw new \InvalidArgumentException('Invalid tax rate');
        }
    }

    public function handle(\Estimate $estimate): Quote
    {
        $net = $estimate->totalCents;
        return new Quote($net, intdiv($net * $this->basisPoints + 5000, 10000));
    }
}
