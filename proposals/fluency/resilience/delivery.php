<?php

declare(strict_types=1);

// Integration test only. Use a disposable Redis listening on loopback.
function same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Expected/actual: ' . var_export([$expected, $actual], true));
    }
}

function redisCall(Redis $redis, string $command, string|int ...$args): mixed
{
    $redis->clearLastError();
    $result = $redis->rawCommand($command, ...$args);
    if (($error = $redis->getLastError()) !== null) {
        throw new RedisException($error);
    }
    return $result;
}

final class Worker
{
    private $process;
    private array $pipes = [];

    public function __construct(private Redis $redis, private string $stream, array $env)
    {
        $this->process = proc_open(
            [PHP_BINARY, ...$this->phpOptions(), __DIR__ . '/worker.php'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR],
            $this->pipes, __DIR__, $env,
        );
        if (!is_resource($this->process)) {
            throw new RuntimeException('Could not start PHP worker');
        }
    }

    private function phpOptions(): array
    {
        // PHP_BINARY uses the same installed configuration by default. Local
        // test runners may add a single ini file without introducing a shell.
        $ini = php_ini_loaded_file();
        return $ini === false ? [] : ['-c', $ini];
    }

    private function call(string $mode, string $payload): string
    {
        if (strlen($payload) > 1024) {
            return 'oversize';
        }
        $wire = json_encode([$mode, base64_encode($payload)], JSON_THROW_ON_ERROR) . "\n";
        if (fwrite($this->pipes[0], $wire) !== strlen($wire)) {
            throw new RuntimeException('Could not send worker input');
        }
        $reads = [$this->pipes[1]];
        $writes = $except = null;
        if (stream_select($reads, $writes, $except, 4) !== 1) {
            throw new RuntimeException('No worker result within four seconds');
        }
        stream_set_timeout($this->pipes[1], 4);
        $line = fgets($this->pipes[1], 2049);
        if ($line === false || !str_ends_with($line, "\n")) {
            throw new RuntimeException('Incomplete worker result');
        }
        return json_decode($line, true, 4, JSON_THROW_ON_ERROR)['status'];
    }

    public function receive(string $owner, ?string $previous = null): array
    {
        $messages = $previous === null
            ? (redisCall($this->redis, 'XREADGROUP', 'GROUP', 'orders', $owner,
                'COUNT', 1, 'STREAMS', $this->stream, '>')[0][1] ?? [])
            : redisCall($this->redis, 'XCLAIM', $this->stream, 'orders', $owner, 0, $previous);
        if (!is_array($messages) || count($messages) !== 1) {
            throw new RuntimeException('Expected one delivery');
        }
        [$id, $fields] = $messages[0];
        same('order', $fields[0]);
        [$pending] = redisCall($this->redis, 'XPENDING', $this->stream, 'orders', $id, $id, 1);
        same($id, $pending[0]);
        same($owner, $pending[1]);
        $count = $pending[3];
        $status = $this->call($previous === null && $count === 1 ? 'first' : 'recover', $fields[1]);
        return ['orders', $id, $owner, $count, $status];
    }

    public function settle(array $ticket): int
    {
        return redisCall($this->redis, 'EVAL', file_get_contents(__DIR__ . '/settle.lua'), 2,
            $this->stream, $this->stream . ':dead', ...$ticket);
    }

    public function close(): void
    {
        if (!is_resource($this->process)) {
            return;
        }
        fclose($this->pipes[0]);
        $until = hrtime(true) + 4_000_000_000;
        do {
            $status = proc_get_status($this->process);
            if (!$status['running']) {
                break;
            }
            usleep(10_000);
        } while (hrtime(true) < $until);

        if ($status['running']) {
            proc_terminate($this->process, 9);
        }
        fclose($this->pipes[1]);
        $exit = proc_close($this->process);
        if ($status['running'] || $exit !== 0) {
            throw new RuntimeException("Worker did not exit cleanly ($exit)");
        }
    }
}

function exercise(Redis $redis, string $key, string $folder, bool $local): void
{
    $token = bin2hex(random_bytes(24));
    $env = array_replace(getenv(), ['FL13_DIR' => $folder, 'FL13_TOKEN' => $token, 'FL14_LOCAL' => $local ? '1' : '0']);
    $grant = $folder . '/grant';
    file_put_contents($grant, $token);
    $db = new PDO('sqlite:' . $folder . '/ledger.db');
    $db->exec(file_get_contents(getenv('GUIDE') . '/schema.sql'));
    redisCall($redis, 'XGROUP', 'CREATE', $key, 'orders', 0, 'MKSTREAM');
    $worker = new Worker($redis, $key, $env);
    $order = ['request' => 'r1', 'sku' => 'BOOK', 'units' => 2];
    $send = static fn (string $wire): string => redisCall($redis, 'XADD', $key, '*', 'order', $wire);
    $encode = static fn (array $value): string => json_encode($value, JSON_THROW_ON_ERROR);
    $pending = static fn (): int => redisCall($redis, 'XPENDING', $key, 'orders')[0];

    try {
        $malformed = $send('{');
        $old = $worker->receive('a');
        $current = $worker->receive('b', $malformed);
        same('malformed', $old[4]);
        same('malformed', $current[4]);
        same(0, $worker->settle($old));
        redisCall($redis, 'SET', $key . ':dead', 'wrong-type');
        try {
            $worker->settle($current);
            throw new RuntimeException('Expected dead-letter storage failure');
        } catch (RedisException $error) {
            same(true, str_contains($error->getMessage(), 'WRONGTYPE'));
        }
        same(1, $pending());
        redisCall($redis, 'DEL', $key . ':dead');
        same(1, $worker->settle($current));
        same(0, $worker->settle($current));
        same(['source', $malformed, 'reason', 'malformed'],
            redisCall($redis, 'XRANGE', $key . ':dead', '-', '+')[0][1]);

        $id = $send($encode($order));
        $paid = $worker->receive('a');
        same('paid', $paid[4]);
        $worker->close();
        $worker = new Worker($redis, $key, $env);
        file_put_contents($grant, '');
        $denied = $worker->receive('a', $id);
        same('denied', $denied[4]);
        same(0, $worker->settle($denied));
        same(0, $worker->settle($paid));
        file_put_contents($grant, $token);
        $replay = $worker->receive('b', $id);
        same('replayed', $replay[4]);
        same(1, $worker->settle($replay));
        $send($encode(array_replace($order, ['units' => 1])));
        $conflict = $worker->receive('a');
        same('conflict', $conflict[4]);
        same(1, $worker->settle($conflict));

        $db->exec("CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT,'fault'); END");
        $missing = $send($encode(array_replace($order, ['request' => 'r2'])));
        $unknown = $worker->receive('a');
        same('unknown', $unknown[4]);
        same(0, $worker->settle($unknown));
        $db->exec('DROP TRIGGER fault');
        $lookup = $worker->receive('b', $missing);
        same('unknown', $lookup[4]);
        same(0, $worker->settle($lookup));
        same(1, $pending());
        same(2, redisCall($redis, 'XLEN', $key . ':dead'));
        same([1, 2500, 3], $db->query("SELECT (SELECT count(*) FROM receipts),
            (SELECT cents FROM wallets WHERE buyer='ana'), (SELECT units FROM inventory)")->fetch(PDO::FETCH_NUM));
    } finally {
        $worker->close();
    }
}

$redis = new Redis();
$redis->connect('127.0.0.1', (int) (getenv('FL13_PORT') ?: 6379), 4.0);
$redis->setOption(Redis::OPT_READ_TIMEOUT, 4.0);
try {
    foreach ([false, true] as $local) {
        $suffix = bin2hex(random_bytes(12));
        $key = 'fl14:{' . $suffix . '}';
        $folder = sys_get_temp_dir() . '/fl14-delivery-' . $suffix;
        if (!mkdir($folder, 0700)) {
            throw new RuntimeException('Could not create disposable ledger directory');
        }
        try {
            exercise($redis, $key, $folder, $local);
        } finally {
            try {
                redisCall($redis, 'DEL', $key, $key . ':dead');
            } finally {
                foreach (glob($folder . '/*') as $file) {
                    unlink($file);
                }
                rmdir($folder);
            }
        }
        printf("FL-14 dead letters, stale acknowledgements and read-only recovery passed (%s)\n",
            $local ? 'local' : 'standard');
    }
} finally {
    $redis->close();
}
