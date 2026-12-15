<?php

declare(strict_types=1);

use FieldGuide\Flows;
use FieldGuide\Sqlite\{Database, SensorLog};
use FieldGuide\Telemetry\{Classify, Record};
use KaririCode\Database\Contract\Connection;

function benchmark(Connection $db, Database $sqlite): void
{
    $stores = ['memory'=>new MemoryJournal(), 'sqlite'=>new SensorLog($sqlite), 'postgres'=>new PgJournal($db)];
    $orders = ['012', '120', '201', '210', '102', '021'];
    echo "round,position,adapter,iterations,mean_us,p95_us,p99_us\n";
    foreach (array_merge($orders, $orders) as $round=>$order) {
        foreach (str_split($order) as $position=>$index) {
            $name = array_keys($stores)[(int) $index];
            $flow = Flows::telemetry(new Classify(800), new Record($stores[$name], "bench-$round"));
            $times = [];
            for ($i = 1; $i <= 600; ++$i) {
                $wire = ['sequence'=>$i, 'tenthsC'=>($i % 10 === 0 ? 800 : 799)];
                $start = hrtime(true);
                $result = $flow->run($wire);
                $elapsed = hrtime(true) - $start;
                outcome($result, 2, $i % 10 === 0 ? 'alert' : 'recorded', $i);
                $flow = $result->next;
                if ($i > 100) {
                    $times[] = $elapsed / 1000;
                }
            }
            sort($times);
            printf("%d,%d,%s,500,%.3f,%.3f,%.3f\n",
                $round + 1, $position + 1, $name, array_sum($times) / 500, $times[474], $times[494]);
        }
    }
}
