<?php

declare(strict_types=1);

namespace Fluency\Equivalence;

use FieldGuide\Arfa\Decision;
use FieldGuide\Commerce\{Charge, Settlement};
use KaririCode\Database\Contract\Connection;
use RuntimeException;
use Throwable;

final readonly class PostgresWallet implements Settlement
{
    public function __construct(private Connection $db) {}

    public function collect(string $buyer, Charge $charge): Decision
    {
        $this->db->beginTransaction();
        try {
            $this->db->executeStatement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $decision = $this->purchase($buyer, $charge);
        } catch (Throwable $cause) {
            $this->db->rollBack();
            throw $cause;
        }

        // A failed acknowledgement escapes to the runner, which discards the session.
        if ($decision->status === 'paid') {
            $this->db->commit();
        } else {
            $this->db->rollBack();
        }
        return $decision;
    }

    private function purchase(string $buyer, Charge $charge): Decision
    {
        $basket = $charge->basket;
        // The fixture has two provisioned buyers. Lock before looking for a receipt.
        $balance = $this->db->executeQuery(
            'SELECT cents FROM pg_temp.wallets WHERE buyer = ? FOR UPDATE', [$buyer],
        )->fetchOne();
        if ($balance === false) {
            throw new RuntimeException('Unprovisioned buyer');
        }
        $prior = $this->db->executeQuery(
            'SELECT sku, units, cents FROM pg_temp.receipts WHERE buyer = ? AND request = ?',
            [$buyer, $basket->request],
        )->fetchAssociative();
        if ($prior !== false) {
            return $prior['sku'] === $basket->sku && (int) $prior['units'] === $basket->units
                ? new Decision('replayed', (int) $prior['cents'])
                : new Decision('conflict');
        }
        if ($charge->cents === null) {
            return new Decision('unknown_sku');
        }
        $reserved = $this->db->executeStatement(
            'UPDATE pg_temp.inventory SET units = units - ? WHERE sku = ? AND units >= ?',
            [$basket->units, $basket->sku, $basket->units],
        );
        if ($reserved !== 1) {
            return new Decision('out_of_stock');
        }
        if ((int) $balance < $charge->cents) {
            return new Decision('insufficient_funds');
        }
        if ($this->db->executeStatement(
            'UPDATE pg_temp.wallets SET cents = cents - ? WHERE buyer = ?', [$charge->cents, $buyer],
        ) !== 1 || $this->db->executeStatement(
            'INSERT INTO pg_temp.receipts (buyer, request, sku, units, cents) VALUES (?, ?, ?, ?, ?)',
            [$buyer, $basket->request, $basket->sku, $basket->units, $charge->cents],
        ) !== 1) {
            throw new RuntimeException('Incomplete settlement');
        }
        return new Decision('paid', $charge->cents);
    }
}
