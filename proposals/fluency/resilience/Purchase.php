<?php

declare(strict_types=1);

use FieldGuide\Arfa\Decision;
use FieldGuide\Commerce\{Charge, Settlement};
use FieldGuide\Sqlite\{Database, Wallet};
use KaririCode\Framework\Exception\FlowException;

final readonly class ReceiptLookup implements Settlement
{
    public function __construct(private PDO $connection) {}

    public function collect(string $buyer, Charge $charge): Decision
    {
        $query = $this->connection->prepare(
            'SELECT sku, units, cents FROM receipts WHERE buyer = ? AND request = ?',
        );
        $query->execute([$buyer, $charge->basket->request]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return new Decision('unknown');
        }
        return $row['sku'] === $charge->basket->sku && $row['units'] === $charge->basket->units
            ? new Decision('replayed', $row['cents'])
            : new Decision('conflict');
    }
}

final class Binding
{
    private ?PDO $connection = null;

    public function __construct(private readonly int $budget, private readonly bool $lookup) {}

    public function bind(string $file): Settlement
    {
        $pdo = $this->connection = new PDO('sqlite:' . $file);
        $db = new Database($pdo);
        $pdo->exec('PRAGMA busy_timeout = ' . min(10, $this->budget));
        if ($this->lookup) {
            $pdo->exec('PRAGMA query_only = ON');
            return new ReceiptLookup($pdo);
        }
        return new Wallet($db);
    }

    public function rolledBack(): bool
    {
        return $this->connection !== null && !$this->connection->inTransaction();
    }
}

final readonly class Purchase
{
    public function __construct(
        private Checkout $checkout,
        private string $authorization,
        private string $payload,
    ) {}

    public function attempt(int $budget): Reply
    {
        $binding = new Binding($budget, false);
        try {
            return $this->checkout->dispatch($this->authorization, $this->payload, $binding->bind(...));
        } catch (FlowException $error) {
            $driver = $error->getPrevious();
            if (!$driver instanceof PDOException) {
                throw $error;
            }
            if (($driver->errorInfo[1] ?? null) === 5 && $binding->rolledBack()) {
                throw new RolledBackBusy('SQLite busy', previous: $error);
            }
            throw new Unconfirmed('Storage failure', previous: $error);
        } catch (PDOException $error) {
            throw new Unconfirmed('Connection failure', previous: $error);
        }
    }

    public function submit(Policy $policy): Reply
    {
        try {
            return $policy->run($this->attempt(...));
        } catch (Unconfirmed) {
            return $this->reconcile();
        }
    }

    public function reconcile(): Reply
    {
        return $this->checkout->dispatch(
            $this->authorization, $this->payload, (new Binding(10, true))->bind(...),
        );
    }
}
