<?php

declare(strict_types=1);

require __DIR__ . '/lab.php';

function check(bool $ok): void
{
    if (!$ok) {
        throw new LogicException('Contract mismatch');
    }
}

foreach ([[], [['other', []]], [['range', ['min'=>1, 'max'=>101]]], [['range', []], ['extra']]] as $bad) {
    try {
        bindRange($bad);
        throw new RuntimeException('Accepted unknown declaration');
    } catch (LogicException) {
    }
}
foreach ([0, 101] as $bad) {
    try {
        new Quantity($bad);
        throw new RuntimeException('Bypassed invariant');
    } catch (DomainException) {
    }
}
$profile = $argv[1];
$flow = flowFor(validatorFor($profile));
foreach ([null, [], '1', ['quantity'=>1, 'tenant'=>'b'], ['quantity'=>true], ['quantity'=>null],
          ['quantity'=>1.0], ['quantity'=>'1'], ['quantity'=>[]], ['count'=>1]] as $raw) {
    $r = $flow->run($raw);
    check($r->isRejected() && $r->run === null && $r->errors[0]->code === 'shape');
}
foreach ([PHP_INT_MIN, ...range(-2, 103), PHP_INT_MAX] as $n) {
    $r = $flow->run(['quantity'=>$n]);
    if ($n < 1 || $n > 100) {
        check($r->isRejected() && $r->run === null && $r->errors[0]->code === 'range');
        continue;
    }
    $s = $r->run->state;
    check($s->data->totalCents === 1250 * $n && $s->version === 2 && count($s->history) === 1
        && $s->hasIntactHistory() && $s->hash === hash('sha256', serialize($s->data)));
}
echo "$profile passed 118 inputs\n";
if (isset($argv[2])) {
    $work = static function () use ($flow): int {
        $start = hrtime(true);
        for ($i = 0; $i < 1000; ++$i) {
            $r = $flow->run(['quantity' => $i % 5 ? 8 : 0]);
            check($i % 5 ? $r->run->state->data->totalCents === 10000 : $r->isRejected());
        }
        return hrtime(true) - $start;
    };
    $work();
    echo $work(), PHP_EOL;
}
