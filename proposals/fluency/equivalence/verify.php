<?php

declare(strict_types=1);

use FieldGuide\Commerce\{PriceBasket, Settle, Settlement};
use FieldGuide\Flows;
use FieldGuide\Sqlite\{Database, Wallet};
use Fluency\Equivalence\{MemoryWallet, PostgresWallet};
use KaririCode\Database\Connection\ConnectionFactory;
use KaririCode\Database\Contract\Connection;
use KaririCode\Database\ValueObject\ConnectionParams;
use KaririCode\Framework\Exception\FlowException;

require getenv('GUIDE') . '/bootstrap.php';
$loader = require getenv('DATABASE') . '/vendor/autoload.php';
$loader->unregister();
$loader->register(false);
require __DIR__ . '/MemoryWallet.php';
require __DIR__ . '/PostgresWallet.php';

function check(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ' received ' . json_encode($actual, JSON_THROW_ON_ERROR));
    }
}

function exercise(Settlement $wallet, Closure $snapshot, ?SqlProbe $probe = null): void
{
    $label = $wallet::class;
    $initial = [5, 5000, 100, 0];
    $paid = [3, 2500, 100, 1];
    $order = ['request'=>'purchase-7', 'sku'=>' book ', 'units'=>2];
    $price = new PriceBasket(['BOOK'=>1250]);
    $settle = new Settle($wallet, 'ana');
    $shop = Flows::checkout($price, $settle);
    $other = Flows::checkout($price, new Settle($wallet, 'leo'));
    $changed = Flows::checkout(new PriceBasket(['BOOK'=>2000]), $settle);
    $removed = Flows::checkout(new PriceBasket([]), $settle);

    check($initial, $snapshot(), $label);
    if ($probe !== null) {
        $probe->fault(true);
        try {
            $shop->run($order);
            throw new RuntimeException('Missing receipt failure');
        } catch (FlowException $failure) {
            $cause = $failure;
            while ($cause->getPrevious() !== null) {
                $cause = $cause->getPrevious();
            }
            check(true, $cause instanceof PDOException, 'Missing driver cause');
            check($probe->sqlState(), (string) $cause->getCode(), 'Unexpected SQLSTATE');
        }
        check($initial, $snapshot(), 'Rollback after debit');
        $probe->fault(false);
    }

    foreach ([
        [$shop, $order + ['buyer'=>'leo'], 'invalid', null, $initial],
        [$shop, ['units'=>0] + $order, 'invalid', null, $initial],
        [$shop, $order, 'paid', 2500, $paid],
        [$changed, ['sku'=>'BOOK'] + $order, 'replayed', 2500, $paid],
        [$removed, $order, 'replayed', 2500, $paid],
        [$other, $order, 'insufficient_funds', null, $paid],
        [$shop, ['units'=>1] + $order, 'conflict', null, $paid],
        [$shop, ['sku'=>'OTHER'] + $order, 'conflict', null, $paid],
        [$shop, ['request'=>'next', 'sku'=>'OTHER'] + $order, 'unknown_sku', null, $paid],
        [$shop, ['request'=>'next', 'units'=>4] + $order, 'out_of_stock', null, $paid],
        [$shop, ['request'=>'next'] + $order, 'paid', 2500, [1, 0, 100, 2]],
    ] as [$flow, $wire, $status, $value, $state]) {
        $result = $flow->run($wire);
        check($status === 'invalid', $result->isRejected(), $label . ' ' . $status);
        if ($result->isRejected()) {
            check(null, $result->run, 'Rejected input reached the pipeline');
        } else {
            $run = $result->run;
            check(2, count($run->stages), 'Stage count');
            check([3, [], []], [$run->state->version, $run->state->errors, $run->state->history], 'ARFA');
            check([$status, $value], [$run->state->data->status, $run->state->data->value], $label);
        }
        check($state, $snapshot(), $label . ' after ' . $status);
    }
    echo $label . " passed\n";
}

$memory = new MemoryWallet();
exercise($memory, $memory->snapshot(...));

final readonly class SqlProbe
{
    public function __construct(private Connection|Database $db) {}

    public function snapshot(): array
    {
        $sql = "SELECT (SELECT units FROM inventory WHERE sku='BOOK') AS books,
            (SELECT cents FROM wallets WHERE buyer='ana') AS ana,
            (SELECT cents FROM wallets WHERE buyer='leo') AS leo,
            (SELECT count(*) FROM receipts) AS receipts";
        if ($this->db instanceof Database) {
            return $this->db->query($sql)->fetch(PDO::FETCH_NUM);
        }
        check(false, $this->db->isTransactionActive(), 'Unfinished transaction');
        return array_map('intval', array_values($this->db->executeQuery($sql)->fetchAssociative()));
    }

    public function sqlState(): string
    {
        return $this->db instanceof Database ? '23000' : '23514';
    }

    public function fault(bool $enable): void
    {
        if ($this->db instanceof Database) {
            $this->db->query($enable
                ? "CREATE TRIGGER fault BEFORE INSERT ON receipts BEGIN SELECT RAISE(ABORT, 'receipt'); END"
                : 'DROP TRIGGER fault');
            return;
        }
        $this->db->executeStatement($enable
            ? 'ALTER TABLE pg_temp.receipts ADD CONSTRAINT fault CHECK (false)'
            : 'ALTER TABLE pg_temp.receipts DROP CONSTRAINT fault');
    }
}

$sqlite = Database::demo();
$probe = new SqlProbe($sqlite);
exercise(new Wallet($sqlite), $probe->snapshot(...), $probe);

$db = (new ConnectionFactory())->createConnection(new ConnectionParams(
    driver: 'pdo_pgsql', host: getenv('PGHOST') ?: 'localhost',
    port: (int) (getenv('PGPORT') ?: 5432), database: 'postgres',
    username: getenv('PGUSER') ?: '', password: getenv('PGPASSWORD') ?: '',
));
$db->executeStatement("SET search_path TO pg_temp");
foreach ([
    'CREATE TEMP TABLE wallets (buyer text PRIMARY KEY, cents integer NOT NULL CHECK (cents >= 0))',
    'CREATE TEMP TABLE inventory (sku text PRIMARY KEY, units integer NOT NULL CHECK (units >= 0))',
    'CREATE TEMP TABLE receipts (buyer text REFERENCES pg_temp.wallets, request text, sku text REFERENCES pg_temp.inventory,
        units integer NOT NULL, cents integer NOT NULL, PRIMARY KEY (buyer, request))',
    "INSERT INTO pg_temp.wallets VALUES ('ana',5000), ('leo',100)",
    "INSERT INTO pg_temp.inventory VALUES ('BOOK',5)",
] as $statement) {
    $db->executeStatement($statement);
}
$probe = new SqlProbe($db);
exercise(new PostgresWallet($db), $probe->snapshot(...), $probe);
