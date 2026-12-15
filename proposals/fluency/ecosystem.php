<?php

declare(strict_types=1);

// Load the lab's pinned framework first and add only the attribute packages.
$loader = require getenv('FRAMEWORK') . '/vendor/autoload.php';
$packages = getenv('EXAMPLES') . '/framework-orders/vendor/kariricode';
foreach (['PropertyInspector'=>'property-inspector', 'Sanitizer'=>'sanitizer', 'Validator'=>'validator'] as $namespace => $dir) {
    $loader->addPsr4("KaririCode\\$namespace\\", "$packages/$dir/src");
}
