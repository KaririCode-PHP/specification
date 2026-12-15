<?php
declare(strict_types=1);
return static function (array $data): array {
    $errors = [];
    if ($data['quantity'] < 1 || $data['quantity'] > 100) {
        $errors[] = invalid('quantity');
    }
    if ($data['months'] < 1 || $data['months'] > 12) {
        $errors[] = invalid('months');
    }
    if ($data['zone'] < 0 || $data['zone'] > 3) {
        $errors[] = invalid('zone');
    }
    return $errors;
};
