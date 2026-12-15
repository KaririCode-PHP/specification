<?php

declare(strict_types=1);

$load = hrtime(true);
if ($argv[1] === 'FL09') {
    require __DIR__ . '/../modular/compose.php';
    require __DIR__ . '/../modular/Adapters.php';
    require __DIR__ . '/../modular/Channels.php';
    foreach (['Billing', 'Checkout', 'Channels'] as $unit) {
        require __DIR__ . "/../native/generated/$unit.php";
    }
} elseif ($argv[1] === 'FL10') {
    require __DIR__ . '/runtime.php';
} else {
    throw new LogicException('Unknown profile');
}

$catalog = new Infrastructure\Memory([1=>1250]);
$flow = Generated\Checkout($catalog, 1, 750)->flow;
$activate = hrtime(true) - $load;
$good = ['quantity'=>2, 'months'=>3, 'zone'=>1];
$bad = ['quantity'=>0, 'zone'=>4] + $good;
$times = [];
for ($i = -500; $i < 5000; ++$i) {
    $start = hrtime(true);
    $result = $flow->run($i % 5 ? $good : $bad, ['revision'=>1]);
    $ns = hrtime(true) - $start;
    if ($i % 5 ? $result->run->state->data->taxCents !== 581 : !$result->isRejected()) {
        throw new RuntimeException('Incorrect result');
    }
    if ($i >= 0) {
        $times[] = $ns;
    }
}
sort($times);
echo implode(',', [$argv[1], $activate, array_sum($times)/5000, $times[4749], $times[4949],
    memory_get_peak_usage(true)]) . "\n";
