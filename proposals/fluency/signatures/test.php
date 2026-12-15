<?php

declare(strict_types=1);

require __DIR__ . '/plans.php';

function verify(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Contract violation');
    }
}

foreach ([
    new class { public function handle(?Line $x): Estimate { throw new Error(); } },
    new class { public function handle(Line $x): int { return 0; } },
    new class { public function handle(Line &$x): Estimate { throw new Error(); } },
] as $bad) {
    try {
        describe($bad);
        throw new RuntimeException('Invalid signature accepted');
    } catch (LogicException) {
    }
}

$operation = new EstimateOrder(new Tariff(1250));
$mode = $argv[1];
$flow = compose($mode, $operation);
$good = ['zone'=>1, 'quantity'=>2, 'months'=>3];
foreach ([[], null, $good + ['tenant'=>'a'], ...array_map(
    static fn($v) => ['zone'=>$v] + $good, [null, false, '1', 1.0, []],
)] as $bad) {
    $r = $flow->run($bad);
    verify($r->run === null && $r->errors[0]->code === 'shape');
}
$count = 0;
foreach ([PHP_INT_MIN, 0, ...range(1, 100), 101, PHP_INT_MAX] as $quantity) {
    foreach ([0, 1, 6, 12, 13] as $months) {
        foreach ([-1, 0, 1, 3, 4] as $zone) {
            $expected = [];
            if ($quantity <= 0 || $quantity >= 101) {
                $expected[] = 'quantity';
            }
            if ($months <= 0 || $months >= 13) {
                $expected[] = 'months';
            }
            if ($zone < 0 || $zone > 3) {
                $expected[] = 'zone';
            }
            $r = $flow->run(compact('zone', 'months', 'quantity'), ['request'=>++$count]);
            if ($expected) {
                verify($r->run === null && array_column($r->errors, 'field') === $expected
                    && array_unique(array_column($r->errors, 'code')) === ['range']);
                continue;
            }
            $s = $r->run->state;
            verify($s->version === 2 && $s->hasIntactHistory() && count($s->history) === 1
                && $s->metadata === ['request'=>$count] && $s->hash === hash('sha256', serialize($s->data))
                && $s->data->totalCents === $quantity * 1250 * $months + $zone * 250);
        }
    }
}
$other = compose($mode, new EstimateOrder(new Tariff(1500)));
verify($other->run($good)->run->state->data->totalCents === 9250);
verify($flow->run($good)->run->state->data->totalCents === 7750);
if (!isset($argv[2])) {
    echo "$mode passed $count combinations and eight shape errors\n";
    exit;
}
$invalid = ['months'=>0, 'zone'=>4] + $good;
foreach (['bind', 'run', 'rebuild'] as $case) {
    $n = $case === 'run' ? 1000 : 250;
    $start = hrtime(true);
    for ($i = 0; $i < $n; ++$i) {
        $current = $case === 'run' ? $flow : compose($mode, $operation);
        if ($case !== 'bind') {
            $result = $current->run($i % 5 ? $good : $invalid);
            verify($i % 5 ? $result->run->state->data->totalCents === 7750 : $result->isRejected());
        }
    }
    $times[$case] = (hrtime(true) - $start) / $n;
}
echo json_encode($times, JSON_THROW_ON_ERROR);
