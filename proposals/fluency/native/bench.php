<?php

declare(strict_types=1);

// Python is only needed to time the historical reference.
$commands = ['native'=>[PHP_BINARY, 'build.php'], 'reference'=>['python3', '-B', '../compiler/build.py']];
echo "round,path,wall_ms,php_peak_bytes\n";
for ($i = 0; $i < 12; ++$i) {
    foreach ($commands as $name => $command) {
        $start = hrtime(true);
        $process = proc_open($command, [1=>['pipe', 'w']], $pipes, __DIR__);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        $ms = (hrtime(true) - $start) / 1e6;
        $data = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        if ($status !== 0 || $data['rebuilt'] !== []) {
            throw new RuntimeException('Expected a successful unchanged build');
        }
        echo "$i,$name,$ms," . ($data['peak'] ?? '') . "\n";
    }
    $commands = array_reverse($commands, true);
}
