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
    require_once __DIR__ . '/../persistence/store.php';
    return store()->status(new Scope(...$identity), $id);
}
