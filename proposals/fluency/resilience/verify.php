<?php

declare(strict_types=1);

use KaririCode\Framework\Exception\FlowException;

require __DIR__ . '/bootstrap.php';

function same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Expected/actual ' . json_encode([$expected, $actual]));
    }
}

final class LabTimer extends Timer
{
    public int $elapsed = 0;
    public int $overrun = 0;
    public array $delays = [];
    public ?PDO $locker = null;
    public ?string $revoke = null;

    public function milliseconds(): int
    {
        return $this->elapsed;
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . intdiv($this->elapsed, 1000));
    }

    public function wait(int $milliseconds): void
    {
        $this->delays[] = $milliseconds;
        $this->elapsed += $milliseconds + $this->overrun;
        if ($this->locker?->inTransaction()) {
            $this->locker->rollBack();
        }
        if ($this->revoke !== null) {
            file_put_contents($this->revoke, '');
        }
    }
}

final class Pause
{
    public function __construct(private Purchase $purchase) {}

    public function hold(int $remaining): Reply
    {
        Fiber::suspend();
        return $this->purchase->attempt($remaining);
    }
}

function lockLedger(PDO $db): void
{
    $db->beginTransaction();
    $db->exec("UPDATE inventory SET units=units WHERE sku='BOOK'");
}

function verify(string $dir): void
{
    $db = new PDO('sqlite:' . $dir . '/ledger.db');
    $db->exec(file_get_contents(getenv('GUIDE') . '/schema.sql'));
    $grant = $dir . '/grant';
    file_put_contents($grant, 'test');
    $checkout = new Checkout($dir);
    $wire = '{"request":"r1","sku":" book ","units":2}';
    $purchase = new Purchase($checkout, 'Bearer test', $wire);
    $clock = new LabTimer();
    $policy = new Policy('wallet', failures: 2, timer: $clock);
    $retry = new Retry(baseMs: 4, capMs: 9);
    $busy = new RolledBackBusy();
    foreach ([1=>4, 2=>8, 3=>9] as $attempt=>$ceiling) {
        for ($i = 0; $i < 100; ++$i) {
            $delay = $retry->delayMilliseconds($busy, $attempt);
            same(true, 0 <= $delay && $delay <= $ceiling);
        }
    }
    same(false, $retry->shouldRetry(new Unconfirmed(), 1));
    same(false, $retry->shouldRetry($busy, 3));
    lockLedger($db);
    same('open', $purchase->submit($policy)->status);
    same('open', $purchase->submit($policy)->status);
    same(1, count($clock->delays));
    $db->rollBack();
    $clock->elapsed += 5000;

    // Invalid input cannot heal a half-open dependency.
    $bad = new Purchase($checkout, 'Bearer test', '{}');
    same('invalid', $bad->submit($policy)->status);
    lockLedger($db);
    $single = new Policy('bounded', retry: new Retry(attempts: 2), timer: $clock);
    try {
        $purchase->submit($single);
        throw new RuntimeException('Retry budget exceeded');
    } catch (RolledBackBusy $error) {
        same(true, $error->getPrevious() instanceof FlowException);
        same(5, $error->getPrevious()->getPrevious()->errorInfo[1]);
    }
    same(2, count($clock->delays));
    $clock->overrun = 100;
    $clock->locker = $db;
    same('deadline', $purchase->submit(new Policy('deadline', new Retry(baseMs: 0), 50, timer: $clock))->status);
    same('unknown', $purchase->reconcile()->status);
    $clock->overrun = 0;

    lockLedger($db);
    $clock->revoke = $grant;
    same('denied', $purchase->submit(new Policy('grant', timer: $clock))->status);
    $clock->revoke = null;
    file_put_contents($grant, 'test');
    same(0, $db->query('SELECT count(*) FROM receipts')->fetchColumn());

    $db->exec("CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT,'fault'); END");
    $before = count($clock->delays);
    same('unknown', $purchase->submit(new Policy('uncertain', timer: $clock))->status);
    same($before, count($clock->delays));
    same(5, $db->query('SELECT units FROM inventory')->fetchColumn());
    $db->exec('DROP TRIGGER fault');

    lockLedger($db);
    same('paid', $purchase->submit(new Policy('retry', timer: $clock))->status);
    same($before + 1, count($clock->delays));
    // Discard the application response and consult a fresh, read-only session.
    same(['replayed', 2500], array_values((array) $purchase->reconcile()));
    $changed = new Purchase($checkout, 'Bearer test', str_replace(':2', ':1', $wire));
    same('conflict', $changed->reconcile()->status);
    file_put_contents($grant, '');
    same('denied', $purchase->reconcile()->status);
    file_put_contents($grant, 'test');

    $late = new LabTimer();
    $late->overrun = 100;
    $late->locker = $db;
    lockLedger($db);
    $second = new Purchase($checkout, 'Bearer test', str_replace('r1', 'r2', $wire));
    same('deadline', $second->submit(new Policy('slow', new Retry(baseMs: 0), 50, timer: $late))->status);

    $pause = new Pause($purchase);
    $probe = new Fiber($policy->run(...));
    $probe->start($pause->hold(...));
    same('open', $purchase->submit($policy)->status);
    $probe->resume();
    same('replayed', $probe->getReturn()->status);
    same('replayed', $purchase->submit($policy)->status);

    $limited = new Policy('limited', capacity: 1);
    $first = new Fiber($limited->run(...));
    $first->start($pause->hold(...));
    same('saturated', $purchase->submit($limited)->status);
    same('replayed', $purchase->submit($policy)->status);
    $first->resume();
    same('replayed', $purchase->submit($limited)->status);
    same([3,2500,1], $db->query("SELECT (SELECT units FROM inventory),
        (SELECT cents FROM wallets WHERE buyer='ana'), (SELECT count(*) FROM receipts)")->fetch(PDO::FETCH_NUM));
    echo "FL-14 retry, jitter, breaker, bulkhead, deadline and reconciliation passed\n";
}

$dir = sys_get_temp_dir() . '/fl14-' . bin2hex(random_bytes(10));
mkdir($dir, 0700);
try {
    verify($dir);
} finally {
    foreach (glob($dir . '/*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
