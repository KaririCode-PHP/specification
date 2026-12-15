<?php

declare(strict_types=1);

require __DIR__ . '/boot.php';

$factory = boot('compiled');
$compiled = $factory(new Tariff(1250));
$reference = boot('cached')(new Tariff(1250));
$other = $factory(new Tariff(1500));
$good = ['zone'=>1, 'quantity'=>2, 'months'=>3];
if ($other->run($good)->run->state->data->totalCents !== 9250
    || $compiled->run($good)->run->state->data->totalCents !== 7750) {
    throw new RuntimeException('Binding leak');
}

function outcome($flow, mixed $raw, int $id): array
{
    $result = $flow->run($raw, ['request'=>$id]);
    if ($result->run === null) {
        return [serialize($result->errors)];
    }
    $state = $result->run->state;
    if (!$state->hasIntactHistory()) {
        throw new RuntimeException('Broken history');
    }
    return [$state->version, $state->hash, $state->metadata, count($state->history),
        $state->data->totalCents, array_column($result->run->stages, 'stage')];
}

$cases = [[], null, $good + ['tenant'=>'a']];
foreach ([null, false, '1', 1.0, []] as $bad) {
    $cases[] = ['zone'=>$bad] + $good;
}
foreach ([PHP_INT_MIN, 0, ...range(1, 100), 101, PHP_INT_MAX] as $quantity) {
    foreach ([0, 1, 6, 12, 13] as $months) {
        foreach ([-1, 0, 1, 3, 4] as $zone) {
            $cases[] = compact('zone', 'months', 'quantity');
        }
    }
}
foreach ($cases as $i => $raw) {
    if (outcome($compiled, $raw, $i) !== outcome($reference, $raw, $i)) {
        throw new RuntimeException("Mismatch at $i");
    }
}
echo count($cases) . " equivalent outcomes\n";
