<?php

declare(strict_types=1);

use KaririCode\Sse\Emitter\SseEmitter;
use KaririCode\Sse\Event\SseEvent;

require __DIR__ . '/read.php';
$token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$route = $_SERVER['REQUEST_METHOD'] . ' ' . $_SERVER['REQUEST_URI'];
if ($route === 'POST /orders') {
    require __DIR__ . '/../operation/edge.php';
}
if ($route === 'POST /graphql') {
    require getenv('EXAMPLES') . '/transports/vendor/autoload.php';
    $request = json_decode(file_get_contents('php://input'), true, 8);
    if (($request['document'] ?? null) !== 'OrderStatus.v1' || !is_array($request['variables'] ?? null)) {
        http_response_code(400);
        return;
    }
    require __DIR__ . '/projection.php';
    header('Content-Type: application/json');
    echo json_encode(project($token, $request['variables']), JSON_THROW_ON_ERROR);
    return;
}
if (!preg_match('#\AGET /events/([1-9][0-9]{0,17})\z#', $route, $match)) {
    http_response_code(404);
    return;
}
require getenv('EXAMPLES') . '/optional/sse/vendor/autoload.php';
$id = $match[1];
$value = snapshot($token, $id);
if (!$value) {
    http_response_code(404);
    return;
}
$cursor = $_SERVER['HTTP_LAST_EVENT_ID'] ?? '0';
$end = $value['phase'] === 'fulfilled' ? 2 : 1;
if ($cursor !== '0' && (!preg_match('/\A' . $id . '-([12])\z/', $cursor, $parts) || (int) $parts[1] > $end)) {
    http_response_code(409);
    return;
}
$last = $cursor === '0' ? 0 : (int) $parts[1];
if ($last === 2) {
    http_response_code(204);
    return;
}
if ($last === $end) {
    http_response_code(200);
    header('Content-Type: text/event-stream');
    echo ": pending\n\n";
    return;
}
$stream = new SseEmitter();
try {
    $stream->start();
    for ($i = $last + 1; $i <= $end; ++$i) {
        $current = snapshot($token, $id);
        if (!$current || !$stream->isConnected()) {
            break;
        }
        $current['phase'] = $i === 1 ? 'accepted' : 'fulfilled';
        $stream->emit(SseEvent::named('status', json_encode($current, JSON_THROW_ON_ERROR))->withId("$id-$i"));
    }
} finally {
    $stream->close();
}
