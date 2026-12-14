<?php

declare(strict_types=1);

// Synthetic credentials shared with the F-02 loopback harness.
function snapshot(string $token, string $id): ?array
{
    $identity = match ($token) {
        'Bearer alpha' => ['a', 'buyer'],
        'Bearer beta' => ['b', 'buyer'],
        default => null,
    };
    if (!$identity || !preg_match('/\A[1-9][0-9]{0,17}\z/', $id)) {
        return null;
    }
    $db = new PDO('pgsql:dbname=postgres');
    $query = $db->prepare("SELECT r.id::text AS id, o.total,
        CASE WHEN f.event IS NULL THEN 'accepted' ELSE 'fulfilled' END AS phase
        FROM receipt r JOIN orders o USING(id)
        JOIN access_grant g USING(tenant,actor)
        LEFT JOIN fulfillment f ON f.event=r.id
        WHERE r.tenant=? AND r.actor=? AND r.id=? AND r.operation='orders.create.v1'");
    $query->execute([...$identity, $id]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}
