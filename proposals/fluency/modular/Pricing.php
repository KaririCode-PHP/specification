<?php

declare(strict_types=1);

namespace Pricing;

interface Catalog
{
    /** Read one immutable revision or fail activation. */
    public function monthlyCents(int $revision): int;
}

final readonly class Snapshot
{
    public \Tariff $tariff;

    public function __construct(Catalog $catalog, public int $revision)
    {
        if ($revision < 1) {
            throw new \InvalidArgumentException('Invalid revision');
        }
        $price = $catalog->monthlyCents($revision);
        if ($price < 1 || $price > 1_000_000) {
            throw new \DomainException('Invalid price');
        }
        $this->tariff = new \Tariff($price);
    }
}
