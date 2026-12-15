<?php

declare(strict_types=1);

$start = hrtime(true);
require __DIR__ . '/boot.php';
$factory = boot($argv[1]);
$price = new Tariff(1250);
$flow = $factory($price);
$startup = hrtime(true) - $start;
$start = hrtime(true);
for ($i = 0; $i < 500; ++$i) {
    $flow = $factory($price);
}
$bind = (hrtime(true) - $start) / 500;
$good = ['zone'=>1, 'quantity'=>2, 'months'=>3];
$bad = ['zone'=>4, 'quantity'=>0] + $good;
$times = [];
for ($i = -500; $i < 5000; ++$i) {
    $raw = $i % 5 ? $good : $bad;
    $start = hrtime(true);
    $result = $flow->run($raw);
    $elapsed = hrtime(true) - $start;
    if ($i % 5 ? $result->run->state->data->totalCents !== 7750 : !$result->isRejected()) {
        throw new RuntimeException('Incorrect outcome');
    }
    if ($i >= 0) {
        $times[] = $elapsed;
    }
}
sort($times);
echo json_encode([$startup, $bind, array_sum($times)/5000, $times[4749], $times[4949],
    getrusage()['ru_maxrss']], JSON_THROW_ON_ERROR);
