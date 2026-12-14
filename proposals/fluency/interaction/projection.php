<?php

declare(strict_types=1);

use KaririCode\GraphQL\Definition\{Argument, FieldDefinition};
use KaririCode\GraphQL\Enum\OperationType;
use KaririCode\GraphQL\Execution\Executor;
use KaririCode\GraphQL\Language\{Field, Operation, Variable, VariableDefinition};
use KaririCode\GraphQL\Schema\Schema;
use KaririCode\GraphQL\Type\{NonNullType, ObjectType};

function project(string $token, array $variables): array
{
    $type = new NonNullType('String');
    $schema = new Schema(
        query: new ObjectType('Query', [
            new FieldDefinition('order', 'Order', [new Argument('id', $type)],
                resolver: static fn($root, array $args) => snapshot($token, $args['id'])),
        ]),
        types: [new ObjectType('Order', [
            new FieldDefinition('id', 'String'),
            new FieldDefinition('total', 'Int'),
            new FieldDefinition('phase', 'String'),
        ])],
    );
    $query = new Operation(OperationType::Query, [
        new Field('order', ['id' => new Variable('id')], [new Field('id'), new Field('total'), new Field('phase')]),
    ], variables: [new VariableDefinition('id', $type)]);
    return (new Executor($schema))->execute($query, variables: $variables)->toResponse();
}
