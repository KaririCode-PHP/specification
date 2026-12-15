<?php

declare(strict_types=1);

use FieldGuide\Commerce\{PriceBasket, Settle};
use FieldGuide\Flows;
use FieldGuide\Sqlite\{Database, Wallet};
use KaririCode\Framework\Exception\FlowException;

require getenv('GUIDE') . '/bootstrap.php';

// Keep the pinned field guide's mappings first.
function loadChannel(string $path): void
{
    $loader = require dirname(getenv('GUIDE')) . '/' . $path . '/vendor/autoload.php';
    $loader->unregister();
    $loader->register(false);
}

final readonly class Reply
{
    public function __construct(public string $status, public ?int $cents = null) {}

    public function json(): string
    {
        return json_encode($this, JSON_THROW_ON_ERROR);
    }
}

final readonly class Checkout
{
    public const int LIMIT = 1024;

    public function __construct(private string $directory) {}

    public function invoke(string $authorization, string $payload): Reply
    {
        // Refresh the fixture grant on every invocation, including an open socket.
        $token = file_get_contents($this->directory . '/grant');
        if ($token === false || $token === '' || !hash_equals('Bearer ' . $token, $authorization)) {
            return new Reply('denied');
        }
        if (strlen($payload) > self::LIMIT) {
            return new Reply('oversize');
        }
        try {
            $input = json_decode($payload, false, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new Reply('malformed');
        }
        if (!$input instanceof stdClass) {
            return new Reply('invalid');
        }

        try {
            $db = new Database(new PDO('sqlite:' . $this->directory . '/ledger.db'));
            $flow = Flows::checkout(
                price: new PriceBasket(['BOOK'=>1250]),
                settle: new Settle(new Wallet($db), buyer: 'ana'),
            );
            $result = $flow->run((array) $input);
        } catch (FlowException $failure) {
            if (!$failure->getPrevious() instanceof PDOException) {
                throw $failure;
            }
            return new Reply('unavailable');
        } catch (PDOException) {
            return new Reply('unavailable');
        }
        if ($result->isRejected()) {
            return new Reply('invalid');
        }
        $run = $result->run;
        if (count($run->stages) !== 2 || $run->state->version !== 3
            || $run->state->errors !== [] || $run->state->history !== []) {
            throw new LogicException('Unexpected checkout state');
        }
        $decision = $run->state->data;
        return new Reply($decision->status, $decision->value);
    }
}

$checkout = new Checkout(getenv('FL13_DIR'));
