<?php

declare(strict_types=1);

use KaririCode\Database\Connection\ConnectionFactory;
use KaririCode\Database\Contract\Connection;
use KaririCode\Database\ValueObject\ConnectionParams;

// Keep the host application's Composer mappings first in this multi-checkout lab.
$loader = require getenv('DATABASE') . '/vendor/autoload.php';
$loader->unregister();
$loader->register(false);

final readonly class DatabaseStore implements OrderWriter, StatusReader
{
    private Connection $db;

    public function __construct()
    {
        $this->db = (new ConnectionFactory())->createConnection(new ConnectionParams(
            driver: 'pdo_pgsql',
            host: getenv('PGHOST') ?: 'localhost',
            port: (int) (getenv('PGPORT') ?: 5432),
            database: 'postgres',
            username: getenv('PGUSER') ?: '',
            password: getenv('PGPASSWORD') ?: '',
        ));
    }

    public function begin(): void
    {
        $this->db->beginTransaction();
        $this->db->executeStatement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->executeStatement("SET LOCAL lock_timeout = '10s'");
    }

    public function granted(Scope $scope): bool
    {
        return $this->db->executeQuery('SELECT 1 FROM access_grant WHERE tenant=? AND actor=? FOR SHARE',
            [$scope->tenant, $scope->actor])->fetchAssociative() !== false;
    }

    public function reserve(ReceiptKey $key, string $digest): int|Prior
    {
        $claim = $this->db->executeQuery('INSERT INTO receipt (tenant,actor,operation,key_hash,fingerprint)
            VALUES (?,?,?,?,?) ON CONFLICT (tenant,actor,operation,key_hash) DO NOTHING RETURNING id',
            [...$key->values(), $digest])->fetchAssociative();
        if ($claim) {
            return $claim['id'];
        }
        $prior = $this->db->executeQuery('SELECT id,total,fingerprint FROM receipt JOIN orders USING(id)
            WHERE tenant=? AND actor=? AND operation=? AND key_hash=?', $key->values())->fetchAssociative();
        if (!$prior) {
            throw new LogicException('Missing projection');
        }
        return new Prior($prior['id'], $prior['total'], $prior['fingerprint']);
    }

    public function cents(string $sku): ?int
    {
        $row = $this->db->executeQuery('SELECT cents FROM catalog WHERE sku=? FOR SHARE', [$sku])->fetchAssociative();
        return $row['cents'] ?? null;
    }

    public function record(int $id, int $total): void
    {
        $affected = $this->db->executeStatement('WITH placed AS (
            INSERT INTO orders(id,total) VALUES (?,?) RETURNING id
        ), queued AS (
            INSERT INTO outbox(event) SELECT id FROM placed RETURNING event
        ) INSERT INTO audit(id) SELECT event FROM queued', [$id, $total]);
        if ($affected !== 1) {
            throw new LogicException('Incomplete order write');
        }
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function abortIfActive(): void
    {
        if ($this->db->isTransactionActive()) {
            $this->db->rollBack();
        }
    }

    public function status(Scope $scope, string $id): ?array
    {
        return $this->db->executeQuery("SELECT r.id::text AS id, o.total,
            CASE WHEN EXISTS (SELECT 1 FROM fulfillment WHERE event=r.id)
            THEN 'fulfilled' ELSE 'accepted' END AS phase
            FROM receipt r JOIN orders o USING(id) JOIN access_grant g USING(tenant,actor)
            WHERE r.tenant=? AND r.actor=? AND r.id=? AND r.operation='orders.create.v1'",
            [$scope->tenant, $scope->actor, $id])->fetchAssociative() ?: null;
    }
}
