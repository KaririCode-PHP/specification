<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\Flow;
use KaririCode\Framework\Pipeline\Stage;
use KaririCode\Framework\Pipeline\StatePipeline;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\Preparation\PreparationError;
use KaririCode\Framework\State\RetentionPolicy;

require getenv('FRAMEWORK') . '/vendor/autoload.php';

final readonly class Command
{
    public function __construct(public string $sku, public int $quantity) {}

    public function fingerprint(): string
    {
        return hash('sha256', "orders.create.v1\n$this->sku\n$this->quantity");
    }
}

function prepare(): Flow
{
    $identity = static fn(mixed $v): mixed => $v;
    return new Flow(
        preparation: new Preparation(
            sanitize: $identity,
            validate: static fn(mixed $v): array => is_array($v) && count($v) === 2
                && is_string($v['sku'] ?? null) && preg_match('/\A[A-Z0-9-]{1,32}\z/', $v['sku'])
                && is_int($v['quantity'] ?? null) && $v['quantity'] >= 1 && $v['quantity'] <= 100
                ? [] : [new PreparationError('input', 'invalid', 'Invalid order')],
            transform: $identity,
            construct: static fn(array $v): Command => new Command($v['sku'], $v['quantity']),
        ),
        pipeline: new StatePipeline([Stage::data('fingerprint', static fn(Command $c): array => [$c, $c->fingerprint()])]),
        retention: RetentionPolicy::disabled(),
    );
}

function row(PDO $db, string $sql, array $args): ?array
{
    $q = $db->prepare($sql);
    $q->execute($args);
    return $q->fetch(PDO::FETCH_ASSOC) ?: null;
}

function createOrder(PDO $db, string $actor, string $tenant, mixed $key, mixed $input): array
{
    $db->beginTransaction();
    try {
        $db->exec("SET TRANSACTION ISOLATION LEVEL READ COMMITTED");
        $db->exec("SET LOCAL lock_timeout = '10s'");
        if (!row($db, 'SELECT 1 FROM access_grant WHERE tenant=? AND actor=? FOR SHARE', [$tenant, $actor])) {
            return ['outcome' => 'denied'];
        }
        $result = prepare()->run($input);
        if ($result->isRejected() || $result->run->state->hasErrors() || !is_string($key) || !preg_match('/\A[a-z0-9-]{1,64}\z/', $key)) {
            return ['outcome' => 'invalid'];
        }
        [$command, $digest] = $result->run->state->data;
        $scope = [$tenant, $actor, 'orders.create.v1', hash('sha256', $key)];
        $claim = row($db, 'INSERT INTO receipt (tenant,actor,operation,key_hash,fingerprint)
            VALUES (?,?,?,?,?) ON CONFLICT DO NOTHING RETURNING id', [...$scope, $digest]);
        if (!$claim) {
            $prior = row($db, 'SELECT id,total,fingerprint FROM receipt JOIN orders USING(id)
                WHERE tenant=? AND actor=? AND operation=? AND key_hash=?', $scope);
            if (!$prior) {
                throw new LogicException('Missing projection');
            }
            if ($prior['fingerprint'] !== $digest) {
                return ['outcome' => 'conflict'];
            }
            $id = $prior['id'];
            $total = $prior['total'];
        } else {
            $price = row($db, 'SELECT cents FROM catalog WHERE sku=? FOR SHARE', [$command->sku]);
            if (!$price) {
                return ['outcome' => 'missing'];
            }
            $total = $price['cents'] * $command->quantity;
            $id = $claim['id'];
            $db->prepare('INSERT INTO orders VALUES (?,?)')->execute([$id, $total]);
            $db->prepare('INSERT INTO outbox (event) VALUES (?)')->execute([$id]);
            $db->prepare('INSERT INTO audit VALUES (?)')->execute([$id]);
        }
        $db->commit();
        return ['outcome' => 'accepted', 'id' => $id, 'total' => $total];
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}
