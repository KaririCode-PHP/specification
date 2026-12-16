<?php

declare(strict_types=1);

namespace KaririCode\Fluency\Measurements;

use RuntimeException;

/** Experimental evidence tooling; not part of the framework. */
function readCsv(string $path, array $header): array
{
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException("Cannot open $path");
    }
    try {
        if (fgetcsv($stream, escape: '') !== $header) {
            throw new RuntimeException("Invalid CSV header: $path");
        }
        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            if (count($row) !== count($header)) {
                throw new RuntimeException("Invalid CSV row: $path");
            }
            $rows[] = $row;
        }
        return $rows;
    } finally {
        fclose($stream);
    }
}

function median(array $values): float
{
    if ($values === []) {
        throw new RuntimeException('Expected at least one sample');
    }
    sort($values, SORT_NUMERIC);
    $mid = intdiv(count($values), 2);
    return count($values) % 2 === 1 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
}

function duration(?string $value): float
{
    if (!is_numeric($value) || !is_finite($number = (float) $value) || $number <= 0) {
        throw new RuntimeException('Invalid duration');
    }
    return $number;
}
