<?php

declare(strict_types=1);

namespace FluencyLab;

use KaririCode\Framework\Adaptive\{AdaptationAction, AdaptiveControl, Comparison, ThresholdRule};
use KaririCode\Framework\Exception\{FlowConfigurationException, FlowException};
use KaririCode\Framework\Flow\{Flow, FlowEdge, FlowResult};
use KaririCode\Framework\Http\FlowHandler;
use KaririCode\Framework\Pipeline\Stage;
use KaririCode\Framework\State\RetentionPolicy;
use KaririCode\Framework\Tests\Support\{Outcome, QueuedPromiseFactory, TaskQueue};
use KaririCode\Http\Message\{ServerRequest, Response, Stream};
use Psr\Http\Message\ServerRequestInterface;

require __DIR__ . '/fixture.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new \LogicException($label);
    }
}

function refuses(string $class, callable $call): void
{
    try {
        $call();
    } catch (\Throwable $e) {
        check($e instanceof $class, $e::class . ' instead of ' . $class);
        return;
    }
    throw new \LogicException('Expected ' . $class);
}

function signature(FlowResult $result): array
{
    if ($result->isRejected()) {
        return ['rejected', array_map(static fn($e) => [$e->field, $e->code, $e->message], $result->errors)];
    }
    $run = $result->run;
    $state = $run->state;
    return [$state->data, $state->version, $state->metadata, $state->hash, $state->errors,
        array_map(static fn($h) => [$h->version, $h->inputHash, $h->outputHash, $h->snapshot], $state->history),
        array_map(static fn($s) => [$s->stage, $s->outcome], $run->stages), array_keys($run->metrics())];
}

$builds = require __DIR__ . '/examples.php';
$flows = array_map(static fn($make) => $make(), $builds);
$invalid = ['', ' ', '0', '-1', '00', '01', '100', '1.5', '1e1', '2x', null, true, 1, [], new \stdClass()];
$inputs = [...array_map(static fn(int $i) => " $i ", range(1, 99)), ...$invalid];
foreach ($inputs as $i => $raw) {
    $meta = ['tenant' => $i % 2 === 0 ? 'A' : 'B'];
    $reference = signature($flows['explicit']->run($raw, $meta));
    foreach ($flows as $flow) {
        check($flow::class === Flow::class, 'execution wrapper');
        $r = $flow->run($raw, $meta);
        check(signature($r) === $reference && $r->next === $flow, 'parity');
        if ($i >= 99) {
            check($r->isRejected() && $r->errors[0]->code === 'range' && $r->actions === [], 'invalid');
        } else {
            $state = $r->run->state;
            $expected = ['cents' => 1250 * ($i + 1) - ($i >= 7 ? 500 : 0)];
            check($state->data === $expected && $state->metadata === $meta, 'oracle');
            check($state->version === 4 && count($state->history) === 3 && $state->hasIntactHistory(), 'history');
            check($state->hash === hash('sha256', serialize($expected)), 'digest');
            check(array_column($r->run->stages, 'stage') === ['price','discount','total'], 'order');
            check($r->run->metric('processor.total.success') === 1.0, 'metrics');
        }
        $queue = new TaskQueue();
        $async = Outcome::of($flow->runAsync($raw, new QueuedPromiseFactory($queue), $meta));
        $queue->run();
        check($async->settled && $async->reason === null && signature($async->value) === $reference, 'promise');
    }
}
printf("H1: %d inputs x 4 syntaxes x sync/queued passed\n", count($inputs));

$price = Stage::data('price', $priceFn);
$discount = Stage::data('discount', $discountFn);
$total = Stage::data('total', $totalFn);
$plan = Plan::from($input);
refuses(\ArgumentCountError::class, static fn() => $plan->through());
refuses(\TypeError::class, static fn() => $plan->through('price'));
refuses(FlowConfigurationException::class, static fn() => $plan->through($price, $price));
refuses(FlowConfigurationException::class, static fn() => Stage::data('invalid name', abs(...)));
$ready = $plan->through($price, $discount, $total);
$built = $ready->build($retention);
check(!method_exists($plan, 'build') && !method_exists($ready, 'run') && !method_exists($built, 'through'), 'phase');
check($ready->build(RetentionPolicy::disabled())->run('1')->run->state->history === [], 'retention');
check(count($built->run('1')->run->state->history) === 3, 'branch reuse');
$watch = static fn($name) => new AdaptiveControl([new ThresholdRule(
    metric: 'pipeline.state.version', comparison: Comparison::Above, threshold: 1.0,
    action: AdaptationAction::skipStage($name),
)]);
refuses(FlowConfigurationException::class, static fn() => $ready->build($retention, $watch('absent')));
$adaptive = $ready->build($retention, $watch('discount'));
$first = $adaptive->run('8');
check(count($first->actions) === 1 && $first->run->state->data['cents'] === 9500, 'current');
check($first->next->run('8')->run->state->data['cents'] === 10000, 'next');
check($adaptive->run('8')->run->state->data['cents'] === 9500, 'isolation');
echo "H2: phase, branch, retention and adaptive checks passed\n";

$calls = 0;
$record = Stage::data('effect', static function ($v) use (&$calls) { ++$calls; return $v; });
$fail = Stage::data('fail', static fn() => throw new \DomainException('failure'));
$barrier = $plan->through($fail, $record)->build($retention);
check($barrier->run('0')->isRejected(), 'preparation barrier');
refuses(FlowException::class, static fn() => $barrier->run('1'));
check($calls === 0, 'fail-fast');
$wrong = $plan->through($discount, $price)->build($retention);
refuses(\TypeError::class, static fn() => $wrong->run('1'));
echo "H3: failure barriers passed. Counterexample: incompatible stages build and fail at run\n";

$seen = 0;
$observe = static function () use (&$seen): void { ++$seen; };
$encode = static fn(FlowResult $r): string => $r->isRejected() ? 'range' : (string) $r->run->state->data['cents'];
$console = new FlowEdge(flow: $built, decode: static fn(array $argv) => $argv[1], encode: $encode, observe: $observe);
$http = new FlowHandler(
    flow: $built,
    decode: static fn(ServerRequestInterface $r) => $r->getParsedBody()['quantity'],
    encode: static fn(FlowResult $r) => new Response(statusCode: $r->isRejected() ? 422 : 200, body: Stream::fromString($encode($r))),
    observe: $observe,
);
foreach (['2','0','8','x'] as $v) {
    $response = $http->handle((new ServerRequest('POST', '/quote'))->withParsedBody(['quantity'=>$v]));
    check($response->getStatusCode() === (in_array($v, ['2','8'], true) ? 200 : 422), 'status');
    check((string) $response->getBody() === $console->handle(['quote', $v]), 'edge parity');
}
check($seen === 8, 'observation count');
echo "H4: HTTP and argv parity, eight observations passed\n";

$source = $prepared;
$head = $source->first('price', static fn(Quantity $q): int => 1250 * $q->value);
$chain = $head->then('discount', static fn(int $n): int => $n >= 10000 ? $n - 500 : $n)
    ->then('total', static fn(int $n): array => ['cents' => $n]);
$typed = $chain->build($retention);
foreach ($inputs as $raw) {
    check(signature($typed->run($raw)) === signature($built->run($raw)), 'typed order');
}
check($head->build($retention)->run('8')->run->state->data === 10000, 'prefix');
$badStart = $source->first('wrong', static fn(\DateTimeImmutable $d): int => $d->getTimestamp());
refuses(\TypeError::class, static fn() => $badStart->build($retention)->run('2'));
echo "H5: typed chain parity passed. Counterexample: PHP alone cannot enforce PHPDoc\n";

$trace = [];
$log = static function (string $label, mixed $value) use (&$trace): mixed {
    $trace[] = $label;
    return $value;
};
$tracked = new Prepared(
    sanitize: static fn($s) => $log('clean', ($input->sanitize)($s)),
    validate: static fn($s) => $log('check', ($input->validate)($s)),
    transform: static fn($s) => $log('convert', ($input->transform)($s)),
    construct: static fn($n) => $log('construct', new Quantity($n)),
);
$instrumented = $tracked->first('work', static fn(Quantity $q) => $log('work', $q->value))->build($retention);
check($trace === [], 'build invoked business code');
$instrumented->run('0');
check($trace === ['clean','check'], 'rejection order');
$trace = [];
$instrumented->run(' 2 ');
check($trace === ['clean','check','convert','construct','work'], 'execution order');
refuses(FlowConfigurationException::class, static fn() => $head->then('price', abs(...))->build($retention));
refuses(FlowConfigurationException::class, static fn() => $source->first('Bad Name', abs(...))->build($retention));
$leak = new \ArrayObject();
$unsafe = $source->first('counter', static function (Quantity $q) use ($leak): int {
    $leak[] = $q->value;
    return count($leak);
})->build($retention);
check($unsafe->run('1')->run->state->data === 1 && $unsafe->run('1')->run->state->data === 2, 'capture control');
echo "H6: phase order passed. Counterexample: readonly composition permits mutable captures\n";

$temporary = $source->first('price', $priceFn)->then('total', $totalFn);
$reference = \WeakReference::create($temporary);
$reused = $temporary->build($retention);
unset($temporary);
check($reference->get() === null, 'flow retained builder');
for ($i = 0; $i < 10000; ++$i) {
    $tenant = $i % 2 === 0 ? 'a' : 'b';
    $out = $reused->run($i % 3 === 0 ? '1' : '2', ['tenant' => $tenant]);
    check($out->run->state->metadata === ['tenant' => $tenant], 'stale metadata');
    check($out->run->state->data['cents'] === ($i % 3 === 0 ? 1250 : 2500), 'stale price');
    $stateRef = \WeakReference::create($out->run->state);
    unset($out);
    check($stateRef->get() === null, 'retained state');
}
echo "H6: builder released, 10000 sequential state checks passed for pure processors\n";
