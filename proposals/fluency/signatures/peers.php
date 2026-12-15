<?php

declare(strict_types=1);

function peer(string $mode, array $ranges): Closure
{
    if ($mode === 'laravel') {
        require_once getenv('EXAMPLES') . '/comparison/vendor/autoload.php';
        $factory = new Illuminate\Validation\Factory(new Illuminate\Translation\Translator(
            new Illuminate\Translation\ArrayLoader(), 'en',
        ));
        foreach ($ranges as $key => [$min, $max]) {
            $rules[$key] = ['numeric', "between:$min,$max"];
        }
        return static function (array $data) use ($factory, $rules): array {
            $result = $factory->make($data, $rules);
            return $result->passes() ? [] : array_map('invalid', array_keys($result->failed()));
        };
    }
    require_once __DIR__ . '/../properties/peer/vendor/autoload.php';
    $validator = Symfony\Component\Validator\Validation::createValidator();
    foreach ($ranges as $key => [$min, $max]) {
        $constraints[$key] = new Symfony\Component\Validator\Constraints\Range(min: $min, max: $max);
    }
    return static function (array $data) use ($validator, $constraints): array {
        $errors = [];
        foreach ($constraints as $field => $range) {
            if (count($validator->validate($data[$field], $range))) {
                $errors[] = invalid($field);
            }
        }
        return $errors;
    };
}
