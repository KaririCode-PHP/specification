<?php

declare(strict_types=1);

final class Worker
{
    private $process;
    private $output;
    public readonly int $pid;

    public function __construct(string $schema, string $task)
    {
        $this->process = proc_open(
            [PHP_BINARY, __DIR__ . '/worker.php', $schema, $task],
            [1=>['pipe', 'w']], $pipes,
        );
        $this->output = $pipes[1];
        stream_set_timeout($this->output, 15);
        $this->pid = (int) fgets($this->output);
        if ($this->pid < 1) {
            throw new RuntimeException('Missing worker session');
        }
    }

    public function result(): string
    {
        $result = stream_get_contents($this->output);
        fclose($this->output);
        equal(0, proc_close($this->process), 'Worker failed');
        return $result;
    }
}

function contend(PDO $admin, string $schema, string $lock, string ...$tasks): array
{
    $workers = [];
    $admin->beginTransaction();
    try {
        $admin->exec($lock);
        foreach ($tasks as $task) {
            $workers[] = new Worker($schema, $task);
        }
        $waiting = $admin->prepare('SELECT cardinality(pg_blocking_pids(?))');
        $deadline = hrtime(true) + 5_000_000_000;
        foreach ($workers as $worker) {
            do {
                $waiting->execute([$worker->pid]);
                if ((int) $waiting->fetchColumn() > 0) {
                    continue 2;
                }
                usleep(5000);
            } while (hrtime(true) < $deadline);
            throw new RuntimeException('No observed lock wait for ' . $worker->pid);
        }
        $admin->commit();
    } finally {
        if ($admin->inTransaction()) {
            $admin->rollBack();
        }
    }
    $results = [];
    foreach ($workers as $worker) {
        $results[] = $worker->result();
    }
    sort($results);
    return $results;
}

function sessions(PDO $admin, string $schema): void
{
    equal(['["unchanged",null]'], contend($admin, $schema,
        "DELETE FROM editors WHERE tenant='south' AND actor='leo'", 'rename'), 'Revocation wins');
    equal('blue-sky', $admin->query("SELECT slug FROM projects WHERE tenant='south'")->fetchColumn(), 'Slug');
    equal(['["alert",1]', '["duplicate",1]'], contend($admin, $schema,
        "SELECT pg_advisory_xact_lock(1202, hashtext('race'))", 'sample', 'sample'), 'First reading');
    equal(1, $admin->query("SELECT count(*) FROM alerts WHERE device='race'")->fetchColumn(), 'One alert');

    // Suppress the worker response on either side of the commit boundary.
    $admin->exec(<<<'SQL'
        CREATE FUNCTION reject_commit() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
            RAISE EXCEPTION 'FL12 deferred receipt failure' USING ERRCODE = '23514';
        END
        $$;
        CREATE CONSTRAINT TRIGGER fault AFTER INSERT ON receipts
            DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION reject_commit();
        SQL);
    equal('', (new Worker($schema, 'lose-response'))->result(), 'Lost refusal');
    $admin->exec('DROP TRIGGER fault ON receipts');
    equal([5, 5000, 0], ledger($admin), 'No durable purchase');
    equal(['["paid",2500]', '["replayed",2500]'], contend($admin, $schema,
        "SELECT cents FROM wallets WHERE buyer='ana' FOR UPDATE", 'purchase', 'purchase'), 'Same key race');
    equal([3, 2500, 1], ledger($admin), 'One durable purchase');

    $admin->exec("TRUNCATE receipts, inventory, wallets;
        INSERT INTO inventory VALUES ('BOOK',5);
        INSERT INTO wallets VALUES ('ana',5000),('leo',100)");
    equal('', (new Worker($schema, 'lose-response'))->result(), 'Lost success');
    equal([3, 2500, 1], ledger($admin), 'Receipt visible before retry');
    equal('["replayed",2500]', (new Worker($schema, 'purchase'))->result(), 'Fresh session replay');
    equal([3, 2500, 1], ledger($admin), 'No second effect');
    echo "PostgreSQL waits and lost responses passed\n";
}

function ledger(PDO $admin): array
{
    return $admin->query("SELECT (SELECT units FROM inventory WHERE sku='BOOK'),
        (SELECT cents FROM wallets WHERE buyer='ana'), (SELECT count(*) FROM receipts)")->fetch(PDO::FETCH_NUM);
}
