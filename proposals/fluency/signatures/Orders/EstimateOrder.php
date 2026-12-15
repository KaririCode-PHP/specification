<?php

declare(strict_types=1);

final readonly class EstimateOrder
{
    public function __construct(private Tariff $tariff) {}

    public function handle(Line $line): Estimate
    {
        $subtotal = $this->tariff->monthlyCents * $line->months * $line->quantity;
        return new Estimate($subtotal + 250 * $line->zone);
    }
}
