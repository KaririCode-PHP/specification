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

require_once __DIR__ . '/../persistence/store.php';

function createOrder(OrderWriter $db, string $actor, string $tenant, mixed $key, mixed $input): array
{
    $scope = new Scope($tenant, $actor);
    try {
        $db->begin();
        if (!$db->granted($scope)) {
            return ['outcome' => 'denied'];
        }
        $result = prepare()->run($input);
        if ($result->isRejected() || $result->run->state->hasErrors() || !is_string($key) || !preg_match('/\A[a-z0-9-]{1,64}\z/', $key)) {
            return ['outcome' => 'invalid'];
        }
        [$command, $digest] = $result->run->state->data;
        $claim = $db->reserve(new ReceiptKey($scope, hash('sha256', $key)), $digest);
        if ($claim instanceof Prior) {
            if ($claim->fingerprint !== $digest) {
                return ['outcome' => 'conflict'];
            }
            $id = $claim->id;
            $total = $claim->total;
        } else {
            $price = $db->cents($command->sku);
            if ($price === null) {
                return ['outcome' => 'missing'];
            }
            $total = $price * $command->quantity;
            $id = $claim;
            $db->record($id, $total);
        }
        $db->commit();
        return ['outcome' => 'accepted', 'id' => $id, 'total' => $total];
    } finally {
        $db->abortIfActive();
    }
}
