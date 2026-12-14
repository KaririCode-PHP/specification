<?php

declare(strict_types=1);

use KaririCode\Framework\State\PayloadState;
use KaririCode\Framework\State\RetentionPolicy;

require getenv('FRAMEWORK') . '/vendor/autoload.php';

foreach (['full' => RetentionPolicy::full(), 'disabled' => RetentionPolicy::disabled()] as $name => $policy) {
    $object = (object) ['amount' => 100];
    $state = PayloadState::create(data: 0, retention: $policy)->transform(static fn() => $object);
    $object->amount = 200;
    $currentMatches = hash('sha256', serialize($state->data)) === $state->hash;
    $history = $state->hasIntactHistory();
    if ($currentMatches || $history !== ($name === 'disabled')) {
        throw new LogicException('Reassess mutable payload behavior');
    }
    echo $name, ' ', json_encode(compact('history', 'currentMatches'), JSON_THROW_ON_ERROR), PHP_EOL;
}
