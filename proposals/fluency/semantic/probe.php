<?php
declare(strict_types=1);

use KaririCode\ClassDiscovery\Scanner\FileScanner;
use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\DependencyInjection\Core\Container;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Validator\Attribute\Validate;

$loader = require getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';
$loader->addPsr4('KaririCode\\ClassDiscovery\\', getenv('DISCOVERY') . '/src');
$loader->addPsr4('KaririCode\\Parser\\', getenv('PARSER') . '/src');
use KaririCode\Parser\Parser\PhpParser;
use KaririCode\Parser\Enum\PhpVersion;
use KaririCode\Parser\ValueObject\ParseConfig;
use KaririCode\Parser\AST\Decl\{ClassNode, MethodNode};
use KaririCode\Parser\AST\Expr\{PropertyAccessNode, VariableNode};
use KaririCode\Parser\AST\Node;

function reads(Node $node, array &$paths): void
{
    if ($node instanceof PropertyAccessNode) {
        $parts = [];
        while ($node instanceof PropertyAccessNode) {
            if ($node->nameExpression() !== null) {
                throw new LogicException('Dynamic access unresolved');
            }
            array_unshift($parts, $node->property());
            $node = $node->object();
        }
        if (!$node instanceof VariableNode) {
            throw new LogicException('Unknown receiver');
        }
        $paths[] = ltrim($node->name(), '$') . '.' . implode('.', $parts);
        return;
    }
    foreach ($node->children() as $child) {
        reads($child, $paths);
    }
}

$root = __DIR__ . '/../signatures/Orders';
$files = glob($root . '/*.php');
$scan = (new FileScanner())->scan($files);
$classes = [];
$parser = new PhpParser();
$config = new ParseConfig(bind: false, typeCheck: false, targetVersion: PhpVersion::Php84);
foreach ($files as $file) {
    $result = $parser->parse(file_get_contents($file), $config);
    if (!$result->ast || $result->diagnostics->errors()) {
        throw new LogicException('Invalid PHP');
    }
    $nodes = array_values(array_filter($result->ast->children(), static fn($n) => $n instanceof ClassNode));
    if (count($nodes) !== 1 || $nodes[0]->name() !== basename($file, '.php') || !$scan->hasClass($nodes[0]->name())) {
        throw new LogicException('Discovery mismatch');
    }
    $class = $nodes[0];
    $entry = ['file'=>basename($file), 'hash'=>hash_file('sha256', $file), 'properties'=>[]];
    foreach ($class->members() as $method) {
        if (!$method instanceof MethodNode) {
            throw new LogicException('Unknown member');
        }
        if ($method->name() === '__construct') {
            foreach ($method->params() as $p) {
                if (!$p->isPromoted()) {
                    throw new LogicException('Expected promoted property');
                }
                $entry['properties'][$p->name()] = $p->type()->name();
            }
        } elseif ($method->name() === 'handle') {
            $paths = [];
            reads($method->body(), $paths);
            $entry['handle'] = [
                'line'=>$method->span()->start->line,
                'input'=>$method->params()[0]->type()->name(),
                'parameter'=>$method->params()[0]->name(),
                'output'=>$method->returnType()->name(),
                'reads'=>$paths,
            ];
        } else {
            throw new LogicException('Unsupported method');
        }
    }
    $classes[$class->name()] = $entry;
}
if ($scan->hasErrors() || count($classes) !== $scan->count()) {
    throw new LogicException('Incomplete inventory');
}

// Execute only the trusted FL-04 fixture, after independent static discovery.
require __DIR__ . '/../signatures/plans.php';
$handler = new class implements PropertyAttributeHandler {
    public array $rules = [];
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): void
    {
        $this->rules[$propertyName] = $attribute->rules[0][1];
    }
};
(new ReflectionPropertyInspector())->inspect(new Line(1, 1, 0), Validate::class, $handler);
$di = new Container();
$di->instance(Tariff::class, new Tariff(1250));
$op = $di->get(EstimateOrder::class);
foreach (describe($op) as $key => [$min, $max]) {
    if (($handler->rules[$key] ?? null) !== compact('min', 'max')) {
        throw new LogicException('Inspector mismatch');
    }
}
$flow = compose('generated', $op);
$r = $flow->run(['quantity'=>2, 'months'=>3, 'zone'=>1]);
if ($r->run->state->data->totalCents !== 7750 || !$r->run->state->hasIntactHistory()
    || !$flow->run(['quantity'=>0, 'months'=>3, 'zone'=>1])->isRejected()) {
    throw new LogicException('Flow mismatch');
}
echo json_encode(['classes'=>$classes, 'constraints'=>$handler->rules,
    'verified'=>['discovery agreement', 'attribute agreement', 'container resolution',
        'generated artifact parity', 'accepted estimate and history', 'invalid quantity rejected']],
    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
