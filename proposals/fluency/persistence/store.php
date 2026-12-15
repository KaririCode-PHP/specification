<?php

declare(strict_types=1);

final readonly class Scope
{
    public function __construct(public string $tenant, public string $actor) {}
}

final readonly class ReceiptKey
{
    public function __construct(public Scope $scope, public string $hash) {}

    public function values(): array
    {
        return [$this->scope->tenant, $this->scope->actor, 'orders.create.v1', $this->hash];
    }
}

final readonly class Prior
{
    public function __construct(public int $id, public int $total, public string $fingerprint) {}
}

interface OrderWriter
{
    public function begin(): void;
    public function granted(Scope $scope): bool;
    public function reserve(ReceiptKey $key, string $digest): int|Prior;
    public function cents(string $sku): ?int;
    public function record(int $id, int $total): void;
    public function commit(): void;
    public function abortIfActive(): void;
}

interface StatusReader
{
    public function status(Scope $scope, string $id): ?array;
}

function store(): OrderWriter&StatusReader
{
    return match (getenv('F04_STORE')) {
        false, 'pdo' => directStore(),
        'database' => databaseStore(),
        default => throw new InvalidArgumentException('Unsupported persistence profile'),
    };
}

function directStore(): DirectStore
{
    require_once __DIR__ . '/direct.php';
    return new DirectStore(new PDO('pgsql:dbname=postgres'));
}

function databaseStore(): DatabaseStore
{
    require_once __DIR__ . '/database.php';
    return new DatabaseStore();
}
