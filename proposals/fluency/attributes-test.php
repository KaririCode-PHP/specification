<?php

declare(strict_types=1);

use Example\Notification\CreateNotificationDPO;
use Example\Profile\CreateUserDPO;
use Example\Registration\CreateUserInput;
use KaririCode\PropertyInspector\Core\{ReflectionChangeApplier, ReflectionPropertyInspector};
use KaririCode\Sanitizer\Core\{AttributeSanitizer, SanitizerEngine};
use KaririCode\Transformer\Core\{AttributeTransformer, TransformerEngine};
use KaririCode\Validator\Core\{AttributeValidator, ValidatorEngine};

require getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';

// Execute the exact fenced declarations from the trusted specification checkout.
foreach (['spec/02-Type-System-and-Domain-Modeling.md', 'arfa/php-examples.md'] as $doc) {
    $source = file_get_contents(__DIR__ . '/../../' . $doc);
    preg_match_all('/\x60{3}php\n(namespace Example\\\\.*?)(?=\x60{3})/s', $source, $matches);
    foreach ($matches[1] as $declaration) {
        $file = tempnam(sys_get_temp_dir(), 'attribute-');
        try {
            file_put_contents($file, "<?php\ndeclare(strict_types=1);\n" . $declaration);
            require $file;
        } finally {
            unlink($file);
        }
    }
}

$inspector = new ReflectionPropertyInspector();
$changes = new ReflectionChangeApplier();
$sanitizer = new AttributeSanitizer(new SanitizerEngine(), $inspector, $changes);
$validator = new AttributeValidator(new ValidatorEngine(), $inspector);
$transformer = new AttributeTransformer(new TransformerEngine(), $inspector, $changes);
$id = '123e4567-e89b-42d3-a456-426614174000';
foreach ([
    [new CreateUserInput(' a@example.org ', ' Ana '), new CreateUserInput('a@example.org', 'Ana')],
    [new CreateUserDPO(' <b>Ana</b> ', ' a@example.org ', '2000-02-29'),
        new CreateUserDPO('Ana', 'a@example.org', '2000-02-29T00:00:00+00:00')],
    [new CreateNotificationDPO(" $id ", ' sms ', ' <b>42</b> ', '{}'),
        new CreateNotificationDPO($id, 'sms', '42', '{}')],
] as [$raw, $expected]) {
    $clean = $sanitizer->sanitize($raw)->object;
    if (!$validator->validate($clean)->isValid() || $transformer->transform($clean)->object != $expected) {
        throw new RuntimeException('Unexpected preparation for ' . $raw::class);
    }
}
foreach ([
    [new CreateUserInput('invalid', str_repeat('x', 101)), ['email','name']],
    [new CreateUserDPO(' X ', 'invalid', '2001-02-29'), ['name','email','birthDate']],
    [new CreateNotificationDPO('invalid', 'unknown', ' ', '{'), ['tenantId','channel','to','payload']],
] as [$raw, $fields]) {
    $result = $validator->validate($sanitizer->sanitize($raw)->object);
    if ($result->failedFields() !== $fields) {
        throw new RuntimeException('Unexpected validation for ' . $raw::class . json_encode($result->failedFields()));
    }
}
echo "Three documented DPOs passed preparation and rejection checks\n";
