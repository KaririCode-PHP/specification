<?php

declare(strict_types=1);

namespace FluencyLab;

require __DIR__ . '/fixture.php';
$builds = require __DIR__ . '/examples.php';
$names = array_keys($builds);
$orders = [[0,1,3,2],[1,2,0,3],[2,3,1,0],[3,0,2,1]];

function batch(\Closure $call, int $count): float
{
    $start = hrtime(true);
    for ($i = 0; $i < $count; ++$i) {
        $call($i);
    }
    return (hrtime(true) - $start) / $count;
}

foreach ($builds as $name => $build) {
    $flow = $build();
    $cases['build'][$name] = $build;
    $cases['execute'][$name] = static fn(int $i) => $flow->run($i % 5 === 0 ? '0' : '8');
    $cases['rebuild'][$name] = static fn(int $i) => $build()->run($i % 5 === 0 ? '0' : '8');
}
echo "case,block,position,syntax,ns\n";
foreach ($cases as $case => $calls) {
    foreach ($calls as $call) {
        batch($call, 2000);
    }
    for ($block = 0; $block < 32; ++$block) {
        foreach ($orders[$block % 4] as $position => $index) {
            $name = $names[$index];
            $time = batch($calls[$name], $case === 'build' ? 20000 : 3000);
            printf("%s,%d,%d,%s,%.3f\n", $case, $block, $position, $name, $time);
        }
    }
}
