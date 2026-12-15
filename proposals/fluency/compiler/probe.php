<?php

declare(strict_types=1);

require __DIR__ . '/../modular/compose.php';
require __DIR__ . '/../modular/Channels.php';
boot('compiled');

function named(?ReflectionType $type, string $where): string
{
    if (!$type instanceof ReflectionNamedType || $type->allowsNull()) {
        throw new LogicException("Expected a non-null named type in $where");
    }
    return $type->getName();
}

$types = [];
foreach ([Tariff::class, Pricing\Catalog::class, Pricing\Snapshot::class,
    EstimateOrder::class, Line::class, Estimate::class, Billing\AddTax::class,
    Billing\Quote::class, Checkout\Plan::class, Channels\EstimateEndpoint::class] as $name) {
    $class = new ReflectionClass($name);
    $entry = ['file'=>realpath($class->getFileName()), 'args'=>[], 'properties'=>[]];
    foreach ($class->getConstructor()?->getParameters() ?? [] as $arg) {
        if ($arg->isVariadic() || $arg->isPassedByReference()) {
            throw new LogicException("Unsupported constructor in $name");
        }
        $entry['args'][$arg->name] = named($arg->getType(), $name);
    }
    foreach ($class->getProperties() as $property) {
        $entry['properties'][$property->name] = named($property->getType(), $name);
    }
    if ($class->hasMethod('handle')) {
        $method = $class->getMethod('handle');
        if (!$method->isPublic() || $method->getNumberOfParameters() !== 1) {
            throw new LogicException("Expected unary handle in $name");
        }
        $entry['stage'] = [named($method->getParameters()[0]->getType(), $name),
            named($method->getReturnType(), $name)];
    }
    $entry['args'] = (object) $entry['args'];
    $entry['properties'] = (object) $entry['properties'];
    $types[$name] = $entry;
}
echo json_encode($types, JSON_THROW_ON_ERROR);
