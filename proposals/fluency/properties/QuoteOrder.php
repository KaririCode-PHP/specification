<?php

declare(strict_types=1);

final readonly class Quantity
{
    public const int MIN = 1;
    public const int MAX = 100;

    public function __construct(public int $units)
    {
        if ($units < self::MIN || $units > self::MAX) {
            throw new DomainException('Quantity outside the order limit');
        }
    }
}

final readonly class QuoteInput
{
    public function __construct(public Quantity $quantity) {}
}

final class Quote
{
    public function __construct(
        public readonly Quantity $quantity,
        public readonly int $unitCents,
    ) {}

    public int $totalCents {
        get => $this->quantity->units * $this->unitCents;
    }
}

final readonly class QuoteOrder
{
    public function handle(QuoteInput $input): Quote
    {
        return new Quote($input->quantity, 1250);
    }
}
