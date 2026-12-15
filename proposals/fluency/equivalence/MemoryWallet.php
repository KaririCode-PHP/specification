<?php

declare(strict_types=1);

namespace Fluency\Equivalence;

use FieldGuide\Arfa\Decision;
use FieldGuide\Commerce\{Charge, Settlement};

final class MemoryWallet implements Settlement
{
    private array $balances = ['ana'=>5000, 'leo'=>100];
    private array $receipts = [];
    private int $books = 5;

    public function collect(string $buyer, Charge $charge): Decision
    {
        $basket = $charge->basket;
        $key = $basket->request;
        $prior = $this->receipts[$buyer][$key] ?? null;
        if ($prior !== null) {
            return $prior->basket->sku === $basket->sku && $prior->basket->units === $basket->units
                ? new Decision('replayed', $prior->cents)
                : new Decision('conflict');
        }
        if ($charge->cents === null) {
            return new Decision('unknown_sku');
        }
        if ($basket->sku !== 'BOOK' || $this->books < $basket->units) {
            return new Decision('out_of_stock');
        }
        if (($this->balances[$buyer] ?? 0) < $charge->cents) {
            return new Decision('insufficient_funds');
        }
        $this->books -= $basket->units;
        $this->balances[$buyer] -= $charge->cents;
        $this->receipts[$buyer][$key] = $charge;
        return new Decision('paid', $charge->cents);
    }

    public function snapshot(): array
    {
        return [$this->books, $this->balances['ana'], $this->balances['leo'],
            array_sum(array_map('count', $this->receipts))];
    }
}
