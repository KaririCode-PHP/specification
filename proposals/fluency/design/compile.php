<?php

declare(strict_types=1);

use KaririCode\Parser\AST\Decl\{FunctionNode, NamespaceNode, TypeNode};
use KaririCode\Parser\AST\Expr\{BinaryNode, NewNode, PropertyAccessNode, VariableNode};
use KaririCode\Parser\AST\Node;
use KaririCode\Parser\Enum\PhpVersion;
use KaririCode\Parser\Parser\PhpParser;
use KaririCode\Parser\ValueObject\ParseConfig;

require getenv('PARSER') . '/vendor/autoload.php';

// A deliberately closed language for the lab. Reviewed value classes are trusted.
const VALUES = ['Basket', 'Zone', 'Subtotal', 'Shipping', 'Quote'];

function valueName(?Node $type): string
{
    if (!$type instanceof TypeNode || $type->isNullable() || $type->isUnion()
        || $type->isIntersection() || !in_array($type->name(), VALUES, true)) {
        throw new DomainException('Expected one known value type');
    }
    return $type->name();
}

function inspectExpression(Node $node, array $parameters, array &$reads): void
{
    if (!in_array($node->kind()->name, ['Variable', 'PropertyAccess', 'Binary', 'Literal', 'Ternary'], true)) {
        throw new DomainException('Unsupported expression ' . $node->kind()->name);
    }
    if ($node instanceof BinaryNode && !in_array($node->operator()->name, ['Asterisk', 'Plus', 'GreaterEqual'], true)) {
        throw new DomainException('Unsupported operator');
    }
    if ($node instanceof VariableNode && !isset($parameters[ltrim($node->name(), '$')])) {
        throw new DomainException('Unbound variable');
    }
    if ($node instanceof PropertyAccessNode) {
        if (!$node->object() instanceof VariableNode || $node->nameExpression() !== null) {
            throw new DomainException('Expected direct property');
        }
        $type = $parameters[ltrim($node->object()->name(), '$')] ?? throw new DomainException('Unknown receiver');
        $reads[] = $type . '::$' . $node->property();
    }
    foreach ($node->children() as $child) {
        inspectExpression($child, $parameters, $reads);
    }
}

function rule(string $path, string $source): array
{
    $config = new ParseConfig(bind: false, typeCheck: false, targetVersion: PhpVersion::Php84);
    $result = (new PhpParser())->parse($source, $config);
    if (!$result->ast || $result->diagnostics->errors()) {
        throw new DomainException("Parse error in $path");
    }
    $nodes = $result->ast->children();
    if (array_map(static fn($n) => $n->kind()->name, $nodes) !== ['Declare_', 'Namespace_', 'Function_']
        || !$nodes[1] instanceof NamespaceNode || $nodes[1]->name() !== 'Shop'
        || !$nodes[2] instanceof FunctionNode || $nodes[2]->returnsRef()) {
        throw new DomainException("Expected one Shop function in $path");
    }
    $fn = $nodes[2];
    $output = valueName($fn->returnType());
    $parameters = [];
    foreach ($fn->params() as $param) {
        $name = ltrim($param->name(), '$');
        $type = valueName($param->type());
        if ($param->isByRef() || $param->isVariadic() || $param->default_() !== null
            || isset($parameters[$name]) || in_array($type, $parameters, true)) {
            throw new DomainException("Ambiguous parameter in $path");
        }
        $parameters[$name] = $type;
    }
    $body = $fn->body()->children();
    $new = $body[0]->children()[0] ?? null;
    if (count($body) !== 1 || $body[0]->kind()->name !== 'Return_' || !$new instanceof NewNode
        || $new->class_()->kind()->name !== 'Name' || $new->class_()->name() !== $output) {
        throw new DomainException("Expected direct construction of $output in $path");
    }
    $reads = [];
    foreach ($new->arguments() as $arg) {
        inspectExpression($arg, $parameters, $reads);
    }
    return [
        'output' => $output, 'function' => $fn->name(), 'inputs' => array_values($parameters),
        'reads' => $reads, 'source' => $path, 'line' => $fn->span()->start->line,
        'sha256' => hash('sha256', $source),
    ];
}

// Only the application chooses trusted inputs and enabled files.
function plan(string $goal, array $inputs, array $files): array
{
    if (!in_array($goal, VALUES, true) || array_diff($inputs, VALUES)
        || $inputs !== array_values(array_unique($inputs)) || in_array($goal, $inputs, true)) {
        throw new DomainException('Invalid boundary');
    }
    $providers = $names = [];
    foreach ($files as $path => $source) {
        $rule = rule($path, $source);
        $type = $rule['output'];
        $name = strtolower($rule['function']);
        if (isset($providers[$type]) || isset($names[$name]) || in_array($type, $inputs, true)) {
            throw new DomainException("Ambiguous producer for $type");
        }
        $providers[$type] = $rule;
        $names[$name] = true;
    }
    $used = $steps = [];
    $visit = function (string $type, array $path) use (&$visit, &$used, &$steps, $providers, $inputs): void {
        if (in_array($type, $inputs, true)) {
            $used[$type] = true;
            return;
        }
        if (isset($steps[$type])) {
            return;
        }
        $trail = implode(' -> ', [...$path, $type]);
        if (in_array($type, $path, true)) {
            throw new DomainException("Cycle $trail");
        }
        $provider = $providers[$type] ?? throw new DomainException("Missing $trail");
        foreach ($provider['inputs'] as $input) {
            $visit($input, [...$path, $type]);
        }
        $steps[$type] = $provider;
    };
    $visit($goal, []);
    if ($extra = array_diff($inputs, array_keys($used))) {
        throw new DomainException('Unused input ' . implode(', ', $extra));
    }
    return ['goal' => $goal, 'inputs' => $inputs, 'steps' => array_values($steps)];
}

function emitPlan(array $plan): string
{
    $variable = static fn(string $type): string => '$' . lcfirst($type);
    $signature = implode(', ', array_map(static fn($t) => $t . ' ' . $variable($t), $plan['inputs']));
    $lines = ['<?php', 'declare(strict_types=1);', 'namespace Shop;', ''];
    foreach ($plan['steps'] as $step) {
        $lines[] = "require_once __DIR__ . " . var_export('/' . $step['source'], true) . ';';
    }
    $lines[] = "return static function ($signature): {$plan['goal']} {";
    foreach ($plan['steps'] as $step) {
        $args = implode(', ', array_map($variable, $step['inputs']));
        $lines[] = '    ' . $variable($step['output']) . ' = ' . $step['function'] . "($args);";
    }
    $lines[] = '    return ' . $variable($plan['goal']) . ';';
    $lines[] = '};';
    return implode("\n", $lines) . "\n";
}

// Report the reviewed Quote hook as source evidence, separate from producer edges.
function totalProjection(string $source): array
{
    $config = new ParseConfig(bind: false, typeCheck: false, targetVersion: PhpVersion::Php84);
    $result = (new PhpParser())->parse($source, $config);
    if (!$result->ast || $result->diagnostics->errors()) {
        throw new DomainException('Cannot read Quote');
    }
    $class = $result->ast->children()[2] ?? null;
    if (!$class instanceof KaririCode\Parser\AST\Decl\ClassNode || $class->name() !== 'Quote') {
        throw new DomainException('Expected Quote');
    }
    foreach ($class->members() as $member) {
        if (!$member instanceof KaririCode\Parser\AST\Decl\PropertyNode || $member->name() !== 'totalCents') {
            continue;
        }
        $hooks = $member->hooks();
        if (count($hooks) !== 1 || $hooks[0]->hookKind()->name !== 'Get') {
            break;
        }
        $sum = $hooks[0]->body();
        if (!$sum instanceof BinaryNode || $sum->operator()->name !== 'Plus') {
            break;
        }
        $reads = [];
        foreach ([$sum->left(), $sum->right()] as $operand) {
            if (!$operand instanceof PropertyAccessNode || !$operand->object() instanceof PropertyAccessNode
                || !$operand->object()->object() instanceof VariableNode
                || $operand->object()->object()->name() !== '$this'
                || $operand->nameExpression() || $operand->object()->nameExpression()) {
                throw new DomainException('Unsupported projection operand');
            }
            $reads[] = $operand->object()->property() . '.' . $operand->property();
        }
        return ['property' => 'Quote::$totalCents', 'reads' => $reads, 'source' => 'Values/Quote.php',
            'line' => $hooks[0]->span()->start->line, 'sha256' => hash('sha256', $source)];
    }
    throw new DomainException('Expected a direct sum in Quote');
}
