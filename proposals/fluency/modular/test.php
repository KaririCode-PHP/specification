<?php

declare(strict_types=1);

use Billing\AddTax;
use Channels\EstimateEndpoint;
use Checkout\Plan;
use Infrastructure\{Memory, Sqlite};

require __DIR__ . '/compose.php';
require __DIR__ . "/Adapters.php";
require __DIR__ . '/Channels.php';

function check(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Failed at line ' . debug_backtrace()[0]['line']);
    }
}

function rejects(string $type, Closure $attempt): void
{
    try {
        $attempt();
    } catch (Throwable $e) {
        if ($e instanceof $type) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Expected $type");
}

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE prices (revision INTEGER PRIMARY KEY, cents INTEGER NOT NULL)');
$db->exec('INSERT INTO prices VALUES (1,1250),(2,1500),(3,0)');
$sql = new Sqlite($db);
$tax = new AddTax(750);
$cases = 0;
foreach ([new Memory([1=>1250, 2=>1500, 3=>0]), $sql] as $catalog) {
    rejects(OutOfBoundsException::class, fn() => new Plan($catalog, 4, $tax));
    rejects(DomainException::class, fn() => new Plan($catalog, 3, $tax));
    $first = new Plan($catalog, 1, $tax);
    $next = new Plan($catalog, 2, $tax);
    foreach ([$next, $first] as $plan) {
        $endpoint = new EstimateEndpoint($plan);
        $revision = $plan->revision;
        foreach ([0, 1, 2, 100, 101] as $quantity) {
            foreach ([0, 1, 3, 12, 13] as $months) {
                foreach ([-1, 0, 1, 3, 4] as $zone) {
                    $line = compact('zone', 'months', 'quantity');
                    [$status, $json] = $endpoint->http(json_encode($line));
                    [$exit, $output] = $endpoint->cli(["$quantity", "$months", "$zone"]);
                    check($output === $json . "\n");
                    $result = $plan->flow->run($line, ['revision'=>$revision]);
                    ++$cases;
                    $errors = [];
                    foreach (['quantity'=>[1,100], 'months'=>[1,12], 'zone'=>[0,3]] as $key => [$lo,$hi]) {
                        if ($line[$key] < $lo || $line[$key] > $hi) {
                            $errors[] = $key;
                        }
                    }
                    if ($errors) {
                        check($result->run === null && $status === 422 && $exit === 2);
                        check(json_decode($json, true) === ['errors'=>$errors]);
                        continue;
                    }
                    $net = $quantity * $months * ($revision === 1 ? 1250 : 1500) + 250 * $zone;
                    check($status === 200 && $exit === 0);
                    check(json_decode($json, true) === [
                        'revision'=>$revision, 'net'=>$net, 'tax'=>(int)round($net * 0.075),
                    ]);
                    $state = $result->run->state;
                    check($state->version === 3 && count($state->history) === 2 && $state->hasIntactHistory());
                    check($state->metadata === ['revision'=>$revision]);
                    check(array_column($result->run->stages, 'stage') === ['estimate', 'tax']);
                }
            }
        }
        check($endpoint->http('{')[0] === 400);
        check($endpoint->http('{"quantity":2,"months":3,"zone":1,"revision":2}')[0] === 422);
        foreach ([[2,'3','1'], ['1e2','3','1'], ['02','3','1'], ['1','3'], ['1','3','1','2']] as $args) {
            check($endpoint->cli($args)[0] === 2);
        }
    }
}
$db->exec('DROP TABLE prices');
rejects(PDOException::class, fn() => new Plan($sql, 1, $tax));
check($endpoint->cli(['2','3','1']) === [0, '{"revision":1,"net":7750,"tax":581}' . "\n"]);
echo "$cases paired cases passed\n";
