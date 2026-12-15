<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function measure(string $dir, int $size): void
{
    file_put_contents($dir . '/grant', 'bench');
    $db = new PDO('sqlite:' . $dir . '/ledger.db');
    $db->exec(file_get_contents(getenv('GUIDE') . '/schema.sql'));
    $purchase = new Purchase(new Checkout($dir), 'Bearer bench', '{"request":"r1","sku":"BOOK","units":2}');
    $policy = new Policy('wallet');
    if ($purchase->attempt(250)->status !== 'paid') {
        throw new RuntimeException('Seed failed');
    }
    echo "pair,position,profile,n,mean_us,p95_us,p99_us\n";
    for ($pair = 1; $pair <= 12; ++$pair) {
        $profiles = $pair % 2 ? ['direct', 'guarded'] : ['guarded', 'direct'];
        foreach ($profiles as $position=>$profile) {
            $times = [];
            $direct = $profile === 'direct';
            for ($i = 0; $i < 100 + $size; ++$i) {
                $start = hrtime(true);
                $reply = $direct ? $purchase->attempt(250) : $purchase->submit($policy);
                $elapsed = hrtime(true) - $start;
                if ($reply->status !== 'replayed' || $reply->cents !== 2500) {
                    throw new RuntimeException('Invalid replay');
                }
                if ($i >= 100) {
                    $times[] = $elapsed / 1000;
                }
            }
            sort($times);
            printf("%d,%d,%s,%d,%.3f,%.3f,%.3f\n",
                $pair, $position + 1, $profile, $size, array_sum($times) / $size,
                $times[(int) ceil(.95 * $size) - 1], $times[(int) ceil(.99 * $size) - 1]);
        }
    }
    if ($db->query("SELECT (SELECT count(*) FROM receipts), (SELECT units FROM inventory),
        (SELECT cents FROM wallets WHERE buyer='ana')")->fetch(PDO::FETCH_NUM) !== [1, 3, 2500]) {
        throw new RuntimeException('Replay changed durable state');
    }
}

$dir = sys_get_temp_dir() . '/fl14-' . bin2hex(random_bytes(10));
mkdir($dir, 0700);
try {
    measure($dir, match ($argv[1] ?? '500') {
        '500'=>500,
        '2500'=>2500,
    });
} finally {
    foreach (glob($dir . '/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
