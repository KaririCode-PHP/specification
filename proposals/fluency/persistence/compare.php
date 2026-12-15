<?php

declare(strict_types=1);

require __DIR__ . '/../operation/operation.php';

function ensure(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}

$schema = 'f04_' . bin2hex(random_bytes(8));
$admin = new PDO('pgsql:dbname=postgres');
$admin->exec("CREATE SCHEMA $schema");
try {
    $admin->exec("SET search_path TO $schema");
    $admin->exec(file_get_contents(__DIR__ . '/../operation/schema.sql'));
    putenv("PGOPTIONS=-c search_path=$schema");
    putenv('F04_STORE=cache');
    try {
        store();
        throw new RuntimeException('Unsupported adapter accepted');
    } catch (InvalidArgumentException) {
        // No fallback to the default.
    }
    $stores = ['pdo' => directStore(), 'database' => databaseStore()];
    $scope = new Scope('a', 'buyer');
    $input = ['sku' => 'LIVRO-1', 'quantity' => 2];
    foreach ($stores as $name => $adapter) {
        ensure($adapter->status($scope, '1') === null, 'absent row');
        $admin->exec('ALTER TABLE orders RENAME TO offline');
        try {
            $adapter->status($scope, '1');
            throw new LogicException('Read outage collapsed to absence');
        } catch (Throwable $e) {
            $cause = $e;
            while ($cause->getPrevious() !== null) {
                $cause = $cause->getPrevious();
            }
            ensure($cause instanceof PDOException && $cause->getCode() === '42P01', $e->getMessage());
        } finally {
            $admin->exec('ALTER TABLE offline RENAME TO orders');
        }
    }
    $baseline = createOrder($stores['pdo'], 'buyer', 'a', 'seed', $input);
    ensure($baseline['total'] === 2500, 'seed');
    foreach ($stores as $adapter) {
        ensure($adapter->status(new Scope('b', 'buyer'), (string) $baseline['id']) === null, 'scope');
        ensure($adapter->status($scope, (string) $baseline['id'])['total'] === 2500, 'read recovery');
    }
    echo "case,block,adapter,us\n";
    foreach (['create', 'replay', 'read'] as $case) {
        for ($block = -2; $block < 24; ++$block) {
            foreach ($block % 2 ? $stores : array_reverse($stores) as $name => $adapter) {
                $start = hrtime(true);
                for ($i = 0; $i < 10; ++$i) {
                    $result = match ($case) {
                        'create' => createOrder($adapter, 'buyer', 'a', "$name-$block-$i", $input),
                        'replay' => createOrder($adapter, 'buyer', 'a', 'seed', $input),
                        'read' => $adapter->status($scope, (string) $baseline['id']),
                    };
                    ensure($result['total'] === 2500 && ($case !== 'replay' || $result === $baseline), $case);
                }
                if ($block >= 0) {
                    printf("%s,%d,%s,%.3f\n", $case, $block, $name, (hrtime(true) - $start) / 10000);
                }
            }
        }
    }
    $rows = $admin->query('SELECT count(*) FROM receipt JOIN orders USING(id) JOIN audit USING(id)
        JOIN outbox ON outbox.event=receipt.id')->fetchColumn();
    ensure($rows === 521, 'ledger parity');
} finally {
    $admin->exec("DROP SCHEMA $schema CASCADE");
}
