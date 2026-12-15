<?php

declare(strict_types=1);

use FieldGuide\Flows;
use FieldGuide\Sqlite\{Database, ProjectDirectory, SensorLog};
use FieldGuide\Telemetry\{Classify, Journal, Record, Stream};
use FieldGuide\Workspace\{Projects, RenameProject};
use KaririCode\Framework\Flow\FlowResult;

require __DIR__ . '/profiles.php';
require __DIR__ . '/sessions.php';

function equal(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ' expected/actual ' . json_encode([$expected, $actual]));
    }
}

function outcome(FlowResult $result, int $stages, string $status, ?int $value = null): void
{
    equal($status === 'invalid', $result->isRejected(), $status);
    if ($result->isRejected()) {
        equal(null, $result->run, 'Rejected input');
        return;
    }
    $state = $result->run->state;
    equal([$stages, $stages + 1, [], [], $status, $value], [
        count($result->run->stages), $state->version, $state->errors, $state->history,
        $state->data->status, $state->data->value,
    ], $status);
}

function samples(int $count): Generator
{
    for ($i = 1; $i <= $count; ++$i) {
        yield ['sequence'=>$i, 'tenthsC'=>799 + (int) ($i >= 501)];
    }
}

function telemetry(Journal $journal): void
{
    $flow = Flows::telemetry(new Classify(800), new Record($journal, 'oven'));
    foreach ([
        [1,799,'recorded',1], [2,800,'alert',2], [2,800,'duplicate',2],
        [2,801,'conflict',2], [1,799,'stale',2], [4,810,'gap',2],
        [3,1501,'invalid',null], [3,790,'recorded',3], [4,810,'alert',4],
    ] as [$sequence, $temperature, $status, $value]) {
        outcome($flow->run(['sequence'=>$sequence, 'tenthsC'=>$temperature]), 2, $status, $value);
    }
    $stream = new Stream(Flows::telemetry(new Classify(800), new Record($journal, 'line')));
    $seen = 0;
    $source = samples(1001);
    foreach ($stream->consume($source) as $result) {
        ++$seen;
        outcome($result, 2, $seen === 501 ? 'alert' : 'recorded', $seen);
        if ($seen === 1000) {
            break;
        }
    }
    equal(1000, $seen, 'Consumed prefix');
    equal(1000, $source->current()['sequence'], 'No prefetch');
}

function workspace(Projects $projects): void
{
    $ana = Flows::workspace(new RenameProject($projects, 'north', 'ana'));
    $leo = Flows::workspace(new RenameProject($projects, 'south', 'leo'));
    $foreign = Flows::workspace(new RenameProject($projects, 'south', 'ana'));
    $wire = ['project'=>7, 'version'=>1, 'slug'=>' Solar   Lab '];
    foreach (['tenant'=>'south', 'actor'=>'leo'] as $key=>$value) {
        outcome($ana->run($wire + [$key=>$value]), 1, 'invalid');
    }
    outcome($foreign->run($wire), 1, 'unchanged');
    outcome($ana->run(['project'=>8] + $wire), 1, 'unchanged');
    outcome($ana->run($wire), 1, 'renamed', 2);
    outcome($ana->run(['slug'=>'Stale'] + $wire), 1, 'unchanged');
    outcome($leo->run(['slug'=>'Blue Sky'] + $wire), 1, 'renamed', 2);
}

function verifyProfile(string $name, Journal $journal, Projects $projects, PDO|Database|null $store): void
{
    telemetry($journal);
    workspace($projects);
    if ($store === null) {
        unset($projects->editors["north"]["ana"]);
    } else {
        $store->query("DELETE FROM editors WHERE tenant='north' AND actor='ana'");
    }
    $revoked = Flows::workspace(new RenameProject($projects, "north", "ana"));
    outcome($revoked->run(["project"=>7, "version"=>2, "slug"=>"Blocked"]), 1, "unchanged");
    if ($store === null) {
        $alerts = $journal->alerts;
        $rows = [];
        foreach ($journal->checkpoints as $device=>$last) {
            $rows[] = [$device, $last->sequence, $last->temperature, (int) $last->hot];
        }
        $edits = [];
        foreach ($projects->projects as $tenant=>$entries) {
            $edits[] = [$tenant, ...$entries[7]];
        }
    } else {
        $alerts = $store->query('SELECT device, sequence FROM alerts')->fetchAll(PDO::FETCH_NUM);
        $rows = $store->query('SELECT device, sequence, temperature, hot FROM checkpoints')->fetchAll(PDO::FETCH_NUM);
        $edits = $store->query('SELECT tenant, slug, version FROM projects')->fetchAll(PDO::FETCH_NUM);
    }
    sort($alerts);
    sort($rows);
    sort($edits);
    equal([['line',501], ['oven',2], ['oven',4]], $alerts, 'Alerts');
    equal([['line',1000,800,1], ['oven',4,810,1]], $rows, 'Checkpoints');
    equal([['north','solar-lab',2], ['south','blue-sky',2]], $edits, 'Tenant isolation');
    echo "$name passed\n";
}

$admin = new PDO('pgsql:dbname=postgres');
$schema = 'fl12_' . bin2hex(random_bytes(8));
$admin->exec("CREATE SCHEMA $schema");
try {
    $admin->exec("SET search_path TO $schema");
    $admin->exec(file_get_contents(__DIR__ . '/shared.sql'));
    $db = session($schema);
    $sqlite = Database::demo();
    if (($argv[1] ?? '') === '--bench') {
        require __DIR__ . '/bench.php';
        benchmark($db, $sqlite);
    } else {
        verifyProfile('Memory', new MemoryJournal(), new MemoryProjects(), null);
        verifyProfile('SQLite', new SensorLog($sqlite), new ProjectDirectory($sqlite), $sqlite);
        verifyProfile('PostgreSQL', new PgJournal($db), new PgProjects($db), $admin);
        sessions($admin, $schema);
    }
} finally {
    $admin->exec("DROP SCHEMA $schema CASCADE");
}
