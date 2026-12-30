<?php

declare(strict_types=1);

/**
 * Writes evidence cases for tools/test_security_receipt.py, one JSON document in each line.
 *
 *     php security-evidence-1.0.php <kcode.phar> <count> <seed>
 *
 * The bytes and the decisions come from the classes of a published KaririCode Devkit, which defined
 * version 1.0 of the evidence. Only this generator needs Devkit: the verifier and its tests do not.
 * The first line holds the owner's documents and the candidate. A decision of null is a refused document.
 */

use KaririCode\Devkit\Security\EvidenceContext;
use KaririCode\Devkit\Security\ProviderScanReport;
use KaririCode\Devkit\Security\ReportOrigin;
use KaririCode\Devkit\Security\ScannedSource;
use KaririCode\Devkit\Security\ScanStatus;
use KaririCode\Devkit\Security\SecurityEvidence;
use KaririCode\Devkit\Security\SecurityFinding;
use KaririCode\Devkit\Security\TrustedPolicyLoader;

[, $phar, $count, $seed] = $argv;
require 'phar://' . realpath($phar) . '/vendor/autoload.php';
mt_srand((int) $seed);

$json = static fn(mixed $value): string => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
$pick = static fn(array $values): mixed => $values[mt_rand(0, count($values) - 1)];
$mostly = static fn(mixed $usual, array $others): mixed => mt_rand(1, 14) > 1 ? $usual : $pick($others);

$versions = [
    'composer-audit' => '2.11.4', 'composer-audit-toolchain' => '2.11.4', 'psalm-taint' => '6.19.1',
    'gitleaks' => '8.30.1', 'opengrep' => '2.2.0', 'opengrep-config' => '2.2.0', 'optional' => '1.0.0',
];
$required = array_values(array_diff(array_keys($versions), ['optional']));
$providers = array_map(static fn(string $id): array => [
    'id' => $id, 'version' => $versions[$id], 'path' => '/owner/tools/' . $id, 'sha256' => hash('sha256', $id),
    'timeout_ms' => 300_000, 'output_bytes' => 16_777_216,
], array_reverse(array_keys($versions)));
$document = ['required' => $required, 'providers' => $providers];
$configurations = [
    $json(['schema_version' => '1.0'] + $document),
    $json(['schema_version' => '1.1'] + $document + ['composer_transport' => ['mode' => 'direct']]),
    $json(['schema_version' => '1.1'] + $document + ['composer_transport' => ['endpoint' => 'http://proxy.example:3128', 'mode' => 'proxy']]),
];
$policies = array_map(
    static fn(string $severity): string => $json(['minimum_blocking_severity' => $severity, 'schema_version' => '1.0']),
    ['info', 'low', 'medium', 'high', 'critical'],
);
$revision = sha1('the candidate');
$source = hash('sha256', 'the source archive of the candidate');
echo $json(['configurations' => $configurations, 'policies' => $policies, 'revision' => $revision, 'source_sha256' => $source]), "\n";

$finding = static function (string $id) use ($pick, $mostly, $versions): SecurityFinding {
    $kind = $pick(['source', 'source', 'package', 'control']);
    $vector = $mostly(null, ['CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H', 'CVSS:4.0/E:A/MPR:L/R:U2']);

    return SecurityFinding::fromArray([
        'schema_version' => '1.0', 'provider' => $mostly($id, ['gitleaks']), 'provider_version' => $mostly($versions[$id], ['0.0.1']),
        'provider_sha256' => hash('sha256', $id), 'rule' => $pick(['kariricode.eval', 'KC:1', 'a+b_c-d']),
        'category' => $pick(['sast', 'sca', 'secret', 'configuration', 'infrastructure', 'other']), 'subject_kind' => $kind,
        'subject' => $pick('source' === $kind ? ['src/A.php', 'src/.hidden/b+c@d_e-f.php', 'a/...'] : ['kariricode/contract', 'pkg:composer/a/b@1.0~dev']),
        'line' => 'source' === $kind ? $pick([1, 7, 2_147_483_647]) : null, 'occurrence' => (string) mt_rand(1, 3),
        'severity' => $pick(['unknown', 'info', 'low', 'medium', 'high', 'critical']), 'confidence' => $pick(['unknown', 'low', 'medium', 'high']),
        'cwe' => $pick([null, 'CWE-1', 'CWE-1321']), 'cve' => $pick([null, 'CVE-2026-0001', 'CVE-2026-1234567']),
        'cvss_vector' => $vector, 'cvss_tenths' => null === $vector ? null : $pick([null, 0, 98, 100]),
    ]);
};
$changes = [
    'one byte' => static fn(string $bytes): string => substr_replace($bytes, chr(mt_rand(32, 126)), mt_rand(0, strlen($bytes) - 1), 1),
    'the verdict' => static fn(string $bytes): string => strtr($bytes, ['"passed":true' => '"passed":false', '"passed":false' => '"passed":true']),
    'the reasons' => static fn(string $bytes): string => (string) preg_replace('/"reasons":\[.*\]/', '"reasons":[]', $bytes),
    'a space' => static fn(string $bytes): string => str_replace(',"scope"', ', "scope"', $bytes),
    'a new key' => static fn(string $bytes): string => str_replace('{"context"', '{"note":1,"context"', $bytes),
    'a repeated key' => static fn(string $bytes): string => str_replace('{"context"', '{"scope":"","context"', $bytes),
    'the end' => static fn(string $bytes): string => substr($bytes, 0, -mt_rand(1, 40)),
];

for ($number = 0; $number < (int) $count; ++$number) {
    [$configuration, $policy] = [mt_rand(0, count($configurations) - 1), mt_rand(0, count($policies) - 1)];
    $context = new EvidenceContext(
        TrustedPolicyLoader::configuration($configurations[$configuration], hash('sha256', $configurations[$configuration])),
        TrustedPolicyLoader::policy($policies[$policy], hash('sha256', $policies[$policy])),
        new ScannedSource($revision, $source, false),
        substr(hash('sha256', (string) mt_rand()), 0, 32),
    );
    $reports = [];
    foreach ([...$required, ...$mostly([], [['optional'], ['unknown'], [$pick($required)]])] as $id) {
        if (1 === mt_rand(1, 25)) {
            continue;
        }
        $findings = [];
        for ($left = 'unknown' === $id ? 0 : $mostly(0, [1, 2, 4]); $left > 0; --$left) {
            $findings[] = $finding($id);
        }
        $reports[] = new ProviderScanReport(new ReportOrigin(
            $id,
            1 === mt_rand(1, 40) ? '0.0.1' : $versions[$id] ?? '9.9.9',
            hash('sha256', 1 === mt_rand(1, 40) ? 'another executable' : $id),
            1 === mt_rand(1, 40) ? hash('sha256', 'another run') : SecurityEvidence::scope($context),
        ), 1 === mt_rand(1, 25) ? $pick(ScanStatus::cases()) : ScanStatus::Complete, $findings);
    }
    shuffle($reports);
    $change = $pick([...array_fill(0, 20, 'nothing'), ...array_keys($changes)]);
    $evidence = SecurityEvidence::create($context, $reports);
    $evidence = 'nothing' === $change ? $evidence : $changes[$change]($evidence);
    try {
        $decision = SecurityEvidence::verify($evidence, hash('sha256', $evidence), $context);
    } catch (Throwable) {
        $decision = null;
    }
    echo $json(['configuration' => $configuration, 'policy' => $policy, 'changed' => $change, 'evidence' => $evidence, 'decision' => $decision]), "\n";
}
