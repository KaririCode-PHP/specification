<?php

declare(strict_types=1);

use KaririCode\Validator\Attribute\Validate;

final readonly class Line
{
    public function __construct(
        #[Validate(['range', ['min'=>1, 'max'=>100]])]
        public int $quantity,
        #[Validate(['range', ['min'=>1, 'max'=>12]])]
        public int $months,
        #[Validate(['range', ['min'=>0, 'max'=>3]])]
        public int $zone,
    ) {}
}

final readonly class Tariff
{
    public function __construct(public int $monthlyCents) {}
}

final readonly class Estimate
{
    public function __construct(public int $totalCents) {}
}

final readonly class EstimateOrder
{
    public function __construct(private Tariff $tariff) {}

    public function handle(Line $line): Estimate
    {
        $subtotal = $this->tariff->monthlyCents * $line->months * $line->quantity;
        return new Estimate($subtotal + 250 * $line->zone);
    }
}
