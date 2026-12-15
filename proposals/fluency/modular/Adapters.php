<?php

declare(strict_types=1);

namespace Infrastructure;

use Pricing\Catalog;

final readonly class Memory implements Catalog
{
    public function __construct(private array $prices) {}

    public function monthlyCents(int $revision): int
    {
        return $this->prices[$revision] ?? throw new \OutOfBoundsException('Missing price');
    }
}

final readonly class Sqlite implements Catalog
{
    public function __construct(private \PDO $db)
    {
        if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite'
            || $db->getAttribute(\PDO::ATTR_ERRMODE) !== \PDO::ERRMODE_EXCEPTION
            || $db->getAttribute(\PDO::ATTR_STRINGIFY_FETCHES)) {
            throw new \InvalidArgumentException('Expected strict SQLite connection');
        }
    }

    public function monthlyCents(int $revision): int
    {
        $query = $this->db->prepare('SELECT cents FROM prices WHERE revision = ?');
        $query->execute([$revision]);
        $price = $query->fetchColumn();
        if ($price === false) {
            throw new \OutOfBoundsException('Missing price');
        }
        if ($query->fetch() !== false) {
            throw new \DomainException('Ambiguous revision');
        }
        return $price;
    }
}
