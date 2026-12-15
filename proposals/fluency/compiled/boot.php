<?php

declare(strict_types=1);

function boot(string $mode): Closure
{
    if ($mode === 'compiled') {
        $base = getenv('EXAMPLES') . '/framework-orders';
        $manifest = json_decode(file_get_contents(__DIR__ . '/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $paths = ['lock', 'build.py', '../semantic/model.py', '../semantic/probe.php', 'factory.tpl', 'factory.php', '../semantic/map.json',
            '../semantic/policy.json', '../signatures/Order.php'];
        foreach (['Tariff', 'Line', 'EstimateOrder', 'Estimate'] as $type) {
            $paths[] = "../signatures/Orders/$type.php";
        }
        foreach ($paths as $path) {
            $file = $path === 'lock' ? "$base/composer.lock" : __DIR__ . "/$path";
            if (!is_file($file) || ($manifest[$path] ?? null) !== hash_file('sha256', $file)) {
                throw new LogicException("Stale artifact: $path");
            }
        }
        require_once "$base/vendor/autoload.php";
        require_once __DIR__ . '/../signatures/Order.php';
        return require __DIR__ . '/factory.php';
    }
    require_once __DIR__ . '/../signatures/plans.php';
    return static fn(Tariff $price) => compose($mode, new EstimateOrder($price));
}
