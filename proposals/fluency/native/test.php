<?php

declare(strict_types=1);

require __DIR__ . '/compiler.php';

function check(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Failed at ' . debug_backtrace()[0]['line']);
    }
}

function reject(string $code, Closure $action): void
{
    try {
        $action();
    } catch (LogicException $e) {
        check(json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR)['code'] === $code);
        return;
    }
    throw new RuntimeException("Expected $code");
}

$types = inventory();
check(count($types) === 12 && count(graph($types)) === 6);
check($types[Checkout\Plan::class]['refs'][Pricing\Snapshot::class] === 'body');
check($types[Checkout\Plan::class]['refs']['EstimateOrder'] === 'boot');
$dir = sys_get_temp_dir() . '/fl09-' . bin2hex(random_bytes(8));
mkdir($dir);
try {
    $all = ['Billing', 'Checkout', 'Channels'];
    check(compileGraph($types, $dir) === $all);
    check(compileGraph($types, $dir) === []);
    foreach ($all as $module) {
        check(file_get_contents("$dir/$module.php") === file_get_contents(__DIR__ . "/../compiler/generated/$module.php"));
    }
    $file = "$dir/Fixture.php";
    foreach ([ROOT_TYPE=>['Channels'], Checkout\Plan::class=>['Checkout', 'Channels'],
        Billing\AddTax::class=>$all, Tariff::class=>$all, Infrastructure\Memory::class=>[]] as $name => $expected) {
        $changed = $types;
        file_put_contents($file, file_get_contents($types[$name]['file']) . "\n");
        $changed[$name]['file'] = $file;
        check(compileGraph($changed, $dir) === $expected);
        check(compileGraph($types, $dir) === $expected);
    }
    file_put_contents("$dir/Billing.php", 'broken');
    check(compileGraph($types, $dir) === ['Billing']);
    foreach (glob("$dir/*.php") as $path) {
        if ($path !== $file) {
            check(file_get_contents($path) === file_get_contents(__DIR__ . '/generated/' . basename($path)));
        }
    }
    foreach (['private'=>'new Hidden(1, 2)', 'import'=>'new \Billing\AddTax(0)',
        'unknown'=>'new Missing()', 'dynamic-target'=>'new $type()'] as $code => $expression) {
        file_put_contents($file, '<?php namespace Channels; use Billing\Quote as Hidden; '
            . 'class Example { function test($type) { return ' . $expression . '; } }');
        reject($code, fn() => graph($types + discover([$file])));
    }
    $changed = $types;
    $changed[Pricing\Snapshot::class]['refs'][Checkout\Plan::class] = 'body';
    reject('cycle', fn() => graph($changed));
    $changed = $types;
    $changed[ROOT_TYPE]['args']['self'] = ROOT_TYPE;
    reject('constructor-cycle', fn() => compileGraph($changed, $dir));
    $changed = $types;
    $changed[ROOT_TYPE]['args']['extra'] = 'int';
    reject('binding', fn() => compileGraph($changed, $dir));
    $changed = $types;
    $changed[Billing\AddTax::class]['stage'][0] = 'int';
    reject('stage', fn() => graph($changed));
    unset($changed[ROOT_TYPE]);
    $changed[Billing\AddTax::class] = $types[Billing\AddTax::class];
    reject("missing-root", fn() => compileGraph($changed, $dir));
    echo "Native compiler checks passed\n";
} finally {
    foreach (glob("$dir/*") as $path) {
        unlink($path);
    }
    rmdir($dir);
}
