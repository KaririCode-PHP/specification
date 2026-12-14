<?php

declare(strict_types=1);

$source = file_get_contents(__DIR__ . '/examples.php');
// Locate boundaries by the next declaration, independent of line wrapping.
$parts = preg_split("/^    '([a-z]+)' => static fn\\(\\) => /m", $source, flags: PREG_SPLIT_DELIM_CAPTURE);
if (count($parts) !== 9) {
    throw new RuntimeException('Expected four expressions');
}
foreach ([1,3,5,7] as $i) {
    $body = rtrim(explode("\n];", $parts[$i + 1])[0], ", \n");
    $tokens = array_filter(PhpToken::tokenize('<?php ' . $body), static fn(PhpToken $t) => !$t->isIgnorable());
    echo $parts[$i], ' ', count($tokens), ' tokens, ', strlen($body), " bytes\n";
}
