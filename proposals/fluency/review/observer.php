<?php

declare(strict_types=1);

use KaririCode\Framework\Flow\FlowEdge;

require __DIR__ . '/../lab/fixture.php';
$builds = require __DIR__ . '/../lab/examples.php';

foreach (['8', '0', 'decode-error'] as $raw) {
    $events = [];
    $edge = new FlowEdge(
        flow: $builds['explicit'](),
        decode: static function (string $input) use (&$events): string {
            $events[] = 'decode';
            return $input === 'decode-error' ? throw new RuntimeException('decode') : $input;
        },
        encode: static function () use (&$events): void {
            $events[] = 'encode';
        },
        observe: static function ($result) use (&$events): void {
            $events[] = $result->isRejected() ? 'rejected' : 'completed';
            throw new RuntimeException('sink');
        },
    );
    try {
        $edge->handle($raw);
    } catch (RuntimeException $failure) {
        $events[] = $failure->getMessage();
    }
    $expected = match ($raw) {
        '8' => ['decode', 'completed', 'sink'],
        '0' => ['decode', 'rejected', 'sink'],
        default => ['decode', 'decode'],
    };
    if ($events !== $expected) {
        throw new LogicException(json_encode($events, JSON_THROW_ON_ERROR));
    }
    echo $raw, ' ', implode(' ', $events), PHP_EOL;
}
