<?php

declare(strict_types=1);

use KaririCode\WebSocket\Contract\{Connection, MessageHandler};
use KaririCode\WebSocket\Handshake\HandshakeNegotiator;
use KaririCode\WebSocket\Message\Message;
use KaririCode\WebSocket\Server\{ServerOptions, WebSocketServer};

require __DIR__ . '/Checkout.php';
loadChannel('optional/websocket');

final readonly class Purchases implements MessageHandler
{
    public function __construct(private Checkout $checkout) {}

    public function onOpen(Connection $connection): void {}
    public function onClose(Connection $connection, int $code, string $reason): void {}
    public function onError(Connection $connection, Throwable $error): void {}

    public function onMessage(Connection $connection, Message $message): void
    {
        $reply = $message->isText()
            ? $this->checkout->invoke($connection->request()->header('authorization') ?? '', $message->payload)
            : new Reply('malformed');
        $connection->send(Message::text($reply->json()));
    }
}

$server = new WebSocketServer(
    new Purchases($checkout),
    new HandshakeNegotiator(allowedOrigins: ['http://127.0.0.1']),
    new ServerOptions(maxPayloadSize: Checkout::LIMIT, maxMessageSize: Checkout::LIMIT,
        maxBufferedOutput: 4096, selectTimeout: .01),
);
$server->listen('127.0.0.1', 0);
echo $server->address(), PHP_EOL;
stream_set_blocking(STDIN, false);
try {
    while (!feof(STDIN) && fgets(STDIN) !== "stop\n") {
        $server->tick();
    }
} finally {
    $server->stop();
}
