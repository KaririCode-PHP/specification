<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function measure(string $dir, int $size, bool $comparison, bool $policyOnly): void
{
    file_put_contents($dir . '/grant', 'bench');
    $db = new PDO('sqlite:' . $dir . '/ledger.db');
    $db->exec(file_get_contents(getenv('GUIDE') . '/schema.sql'));
    $purchase = new Purchase(new Checkout($dir), 'Bearer bench', '{"request":"r1","sku":"BOOK","units":2}');
    $policy = new Policy('wallet');
    $local = new Policy('wallet', local: true);
    $sample = new Reply('replayed', 2500);
    $noIo = static fn(int $remaining): Reply => $sample;
    if ($purchase->attempt(250)->status !== 'paid') {
        throw new RuntimeException('Seed failed');
    }
    echo "pair,position,profile,n,mean_us,p95_us,p99_us\n";
    $orders = $comparison ? [
        ['direct', 'guarded', 'local'],
        ['direct', 'local', 'guarded'],
        ['guarded', 'direct', 'local'],
        ['guarded', 'local', 'direct'],
        ['local', 'direct', 'guarded'],
        ['local', 'guarded', 'direct'],
    ] : [['direct', 'guarded'], ['guarded', 'direct']];
    for ($pair = 1; $pair <= 12; ++$pair) {
        foreach ($orders[($pair - 1) % count($orders)] as $position=>$profile) {
            $times = [];
            $selected = match ($profile) { 'guarded' => $policy, 'local' => $local, default => null };
            for ($i = 0; $i < 100 + $size; ++$i) {
                $start = hrtime(true);
                $reply = $policyOnly
                    ? ($selected === null ? $noIo(250) : $selected->run($noIo))
                    : ($selected === null ? $purchase->attempt(250) : $purchase->submit($selected));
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
    $mode = $argv[2] ?? 'original';
    if (!in_array($mode, ['original', 'compare', 'policy-only'], true)) {
        throw new InvalidArgumentException('Expected original, compare, or policy-only');
    }
    measure($dir, match ($argv[1] ?? '500') {
        '500'=>500,
        '2500'=>2500,
        '100000'=> $mode === 'policy-only' ? 100_000 : throw new InvalidArgumentException('100000 is for policy-only'),
    }, $mode !== 'original', $mode === 'policy-only');
} finally {
    foreach (glob($dir . '/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
