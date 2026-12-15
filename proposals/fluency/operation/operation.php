<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\Flow;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Validator\Attribute\Validate;
use KaririCode\Validator\Core\{AttributeValidator, ValidatorEngine};
use KaririCode\Framework\Pipeline\Stage;
use KaririCode\Framework\Pipeline\StatePipeline;
use KaririCode\Framework\Preparation\Preparation;
use KaririCode\Framework\Preparation\PreparationError;
use KaririCode\Framework\State\RetentionPolicy;

require __DIR__ . '/../ecosystem.php';

final readonly class Command
{
    public function __construct(public string $sku, public int $quantity) {}

    public function fingerprint(): string
    {
        return hash('sha256', "orders.create.v1\n$this->sku\n$this->quantity");
    }
}

final readonly class OrderInput
{
    private function __construct(
        #[Validate('required', ['pattern', ['pattern'=>'/\A[A-Z0-9-]{1,32}\z/']])]
        public string $sku,
        #[Validate(['range', ['min'=>1, 'max'=>100]])]
        public int $quantity,
    ) {}

    public static function decode(mixed $input): ?self
    {
        if (!is_array($input) || count($input) !== 2 || !is_string($input['sku'] ?? null)
            || !is_int($input['quantity'] ?? null)) {
            return null;
        }
        return new self($input['sku'], $input['quantity']);
    }

    public static function validate(?self $input): array
    {
        static $validator = new AttributeValidator(new ValidatorEngine(), new ReflectionPropertyInspector());
        return $input !== null && $validator->validate($input)->isValid()
            ? [] : [new PreparationError('input', 'invalid', 'Invalid order')];
    }

    public static function unchanged(self $input): self
    {
        return $input;
    }

    public static function command(self $input): Command
    {
        return new Command($input->sku, $input->quantity);
    }
}

final class IdentifyOrder
{
    public static function handle(Command $command): array
    {
        return [$command, $command->fingerprint()];
    }
}

function prepare(): Flow
{
    return new Flow(
        preparation: new Preparation(
            sanitize: OrderInput::decode(...),
            validate: OrderInput::validate(...),
            transform: OrderInput::unchanged(...),
            construct: OrderInput::command(...),
        ),
        pipeline: new StatePipeline([Stage::data('fingerprint', IdentifyOrder::handle(...))]),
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
