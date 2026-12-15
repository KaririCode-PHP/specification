<?php

declare(strict_types=1);

use FieldGuide\Arfa\Decision;
use FieldGuide\Telemetry\{Checkpoint, Journal, Sample};
use FieldGuide\Workspace\{Projects, Rename};
use KaririCode\Database\Connection\ConnectionFactory;
use KaririCode\Database\Contract\Connection;
use KaririCode\Database\ValueObject\ConnectionParams;

require getenv('GUIDE') . '/bootstrap.php';
$loader = require getenv('DATABASE') . '/vendor/autoload.php';
$loader->unregister();
$loader->register(false);

function session(string $schema): Connection
{
    if (!preg_match('/\Afl12_[0-9a-f]{16}\z/', $schema)) {
        throw new InvalidArgumentException('Invalid experiment schema');
    }
    $db = (new ConnectionFactory())->createConnection(new ConnectionParams(
        driver: 'pdo_pgsql', host: getenv('PGHOST') ?: 'localhost',
        port: (int) (getenv('PGPORT') ?: 5432), database: 'postgres',
        username: getenv('PGUSER') ?: '', password: getenv('PGPASSWORD') ?: '',
    ));
    $db->executeStatement("SET search_path TO $schema, pg_temp");
    $db->executeStatement("SET lock_timeout = '10s'");
    $db->executeStatement("SET default_transaction_isolation = 'read committed'");
    return $db;
}

final class MemoryJournal implements Journal
{
    public array $checkpoints = [];
    public array $alerts = [];

    public function append(string $device, Sample $sample): Decision
    {
        $last = $this->checkpoints[$device] ?? new Checkpoint();
        $decision = $last->decide($sample);
        if ($decision->value !== $last->sequence) {
            $this->checkpoints[$device] = new Checkpoint(
                $sample->reading->sequence, $sample->reading->tenthsC, $sample->hot,
            );
            if ($decision->status === 'alert') {
                $this->alerts[] = [$device, $decision->value];
            }
        }
        return $decision;
    }
}

final class MemoryProjects implements Projects
{
    public array $editors = ['north'=>['ana'=>true], 'south'=>['leo'=>true]];
    public array $projects = ['north'=>[7=>['first', 1]], 'south'=>[7=>['second', 1]]];

    public function rename(string $tenant, string $actor, Rename $change): Decision
    {
        if (!isset($this->editors[$tenant][$actor])
            || ($this->projects[$tenant][$change->project][1] ?? null) !== $change->version) {
            return new Decision('unchanged');
        }
        $this->projects[$tenant][$change->project] = [$change->slug, $change->version + 1];
        return new Decision('renamed', $change->version + 1);
    }
}

final readonly class PgJournal implements Journal
{
    public function __construct(private Connection $db) {}

    public function append(string $device, Sample $sample): Decision
    {
        $this->db->beginTransaction();
        try {
            // Serialize even the first reading, when no checkpoint row exists.
            $this->db->executeQuery('SELECT pg_advisory_xact_lock(1202, hashtext(?))', [$device])->fetchOne();
            $row = $this->db->executeQuery(
                'SELECT sequence, temperature, hot FROM checkpoints WHERE device=?', [$device],
            )->fetchAssociative();
            $last = $row === false ? new Checkpoint()
                : new Checkpoint((int) $row['sequence'], (int) $row['temperature'], (bool) $row['hot']);
            $decision = $last->decide($sample);
            if ($decision->value !== $last->sequence) {
                $this->db->executeStatement(
                    'INSERT INTO checkpoints (device, sequence, temperature, hot) VALUES (?,?,?,?)
                     ON CONFLICT(device) DO UPDATE SET sequence=excluded.sequence,
                     temperature=excluded.temperature, hot=excluded.hot',
                    [$device, $sample->reading->sequence, $sample->reading->tenthsC, (int) $sample->hot],
                );
                if ($decision->status === 'alert') {
                    $this->db->executeStatement('INSERT INTO alerts VALUES (?,?)', [$device, $decision->value]);
                }
            }
        } catch (Throwable $cause) {
            $this->db->rollBack();
            throw $cause;
        }
        $this->db->commit();
        return $decision;
    }
}

final readonly class PgProjects implements Projects
{
    public function __construct(private Connection $db) {}

    public function rename(string $tenant, string $actor, Rename $change): Decision
    {
        $rows = $this->db->executeStatement(
            'WITH authorized AS (
                SELECT tenant FROM editors WHERE tenant=? AND actor=? FOR SHARE
             )
             UPDATE projects SET slug=?, version=version+1 FROM authorized
             WHERE projects.tenant=authorized.tenant AND id=? AND version=?',
            [$tenant, $actor, $change->slug, $change->project, $change->version],
        );
        return $rows === 1 ? new Decision('renamed', $change->version + 1) : new Decision('unchanged');
    }
}
