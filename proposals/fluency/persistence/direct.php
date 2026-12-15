<?php

declare(strict_types=1);

final readonly class DirectStore implements OrderWriter, StatusReader
{
    public function __construct(private PDO $db) {}

    private function one(string $sql, array $args): ?array
    {
        $q = $this->db->prepare($sql);
        $q->execute($args);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function begin(): void
    {
        $this->db->beginTransaction();
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->exec("SET LOCAL lock_timeout = '10s'");
    }

    public function granted(Scope $scope): bool
    {
        return $this->one('SELECT 1 FROM access_grant WHERE tenant=? AND actor=? FOR SHARE',
            [$scope->tenant, $scope->actor]) !== null;
    }

    public function reserve(ReceiptKey $key, string $digest): int|Prior
    {
        $claim = $this->one('INSERT INTO receipt (tenant,actor,operation,key_hash,fingerprint)
            VALUES (?,?,?,?,?) ON CONFLICT DO NOTHING RETURNING id', [...$key->values(), $digest]);
        if ($claim) {
            return $claim['id'];
        }
        $prior = $this->one('SELECT id,total,fingerprint FROM receipt JOIN orders USING(id)
            WHERE tenant=? AND actor=? AND operation=? AND key_hash=?', $key->values());
        if (!$prior) {
            throw new LogicException('Missing projection');
        }
        return new Prior($prior['id'], $prior['total'], $prior['fingerprint']);
    }

    public function cents(string $sku): ?int
    {
        return $this->one('SELECT cents FROM catalog WHERE sku=? FOR SHARE', [$sku])['cents'] ?? null;
    }

    public function record(int $id, int $total): void
    {
        foreach ([
            'INSERT INTO orders VALUES (?,?)' => [$id, $total],
            'INSERT INTO outbox (event) VALUES (?)' => [$id],
            'INSERT INTO audit VALUES (?)' => [$id],
        ] as $sql => $args) {
            $statement = $this->db->prepare($sql);
            $statement->execute($args);
            if ($statement->rowCount() !== 1) {
                throw new LogicException('Incomplete order write');
            }
        }
    }

    public function commit(): void
    {
        $this->db->commit();
    }

    public function abortIfActive(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    public function status(Scope $scope, string $id): ?array
    {
        return $this->one("SELECT r.id::text AS id, o.total,
            CASE WHEN f.event IS NULL THEN 'accepted' ELSE 'fulfilled' END AS phase
            FROM receipt r JOIN orders o USING(id)
            JOIN access_grant g USING(tenant,actor)
            LEFT JOIN fulfillment f ON f.event=r.id
            WHERE r.tenant=? AND r.actor=? AND r.id=? AND r.operation='orders.create.v1'",
            [$scope->tenant, $scope->actor, $id]);
    }
}
