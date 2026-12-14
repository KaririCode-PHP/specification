<?php

declare(strict_types=1);

require __DIR__ . '/operation.php';

// Loopback harness only. The token fixes both actor and tenant.
$http = PHP_SAPI === 'cli-server';
try {
    $request = json_decode(file_get_contents($http ? 'php://input' : 'php://stdin'), true, 8, JSON_THROW_ON_ERROR);
    $identity = match ($request['token'] ?? null) {
        'alpha' => ['buyer', 'a'],
        'beta' => ['buyer', 'b'],
        'gamma' => ['other', 'a'],
        default => null,
    };
    $db = new PDO('pgsql:dbname=postgres');
    $answer = $identity === null ? ['outcome' => 'denied']
        : createOrder($db, $identity[0], $identity[1], $request['key'] ?? '', $request['input'] ?? null);
    if (getenv('F02_LOSE_REPLY') === '1') {
        exit(73);
    }
} catch (JsonException) {
    $answer = ['outcome' => 'invalid'];
} catch (Throwable) {
    $answer = ['outcome' => 'uncertain'];
}
[$status, $exit] = match ($answer['outcome']) {
    'accepted' => [201, 0],
    'denied' => [403, 77],
    'conflict' => [409, 75],
    'missing' => [404, 66],
    'invalid' => [422, 65],
    'uncertain' => [503, 70],
};
if ($http) {
    http_response_code($status);
    header('Content-Type: application/json');
}
echo json_encode($answer, JSON_THROW_ON_ERROR);
exit($http ? 0 : $exit);
