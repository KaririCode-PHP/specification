<?php
declare(strict_types=1);

use KaririCode\ClassDiscovery\Scanner\FileScanner;
$loader = require getenv('EXAMPLES') . '/framework-orders/vendor/autoload.php';
$loader->addPsr4('KaririCode\\ClassDiscovery\\', getenv('DISCOVERY') . '/src');
$loader->addPsr4('KaririCode\\Parser\\', getenv('PARSER') . '/src');
use KaririCode\Parser\Parser\PhpParser;
use KaririCode\Parser\Enum\PhpVersion;
use KaririCode\Parser\ValueObject\ParseConfig;
use KaririCode\Parser\AST\Decl\{ClassNode, InterfaceNode, NamespaceNode, UseNode};
use KaririCode\Parser\AST\Expr\{FunctionCallNode, NameNode, NewNode, StaticCallNode};
use KaririCode\Parser\AST\Stmt\UseGroupNode;
use KaririCode\Parser\AST\Node;

function problem(string $code, string ...$path): never
{
    throw new LogicException(json_encode(compact('code', 'path'), JSON_THROW_ON_ERROR));
}

function references(Node $node, string $ns, array $imports, array &$refs): void
{
    if ($node instanceof NewNode || $node instanceof StaticCallNode) {
        $class = $node->class_();
        if (!$class instanceof NameNode) {
            problem('dynamic-target', $ns);
        }
        $name = $class->name();
        $parts = explode('\\', $name, 2);
        $ref = str_starts_with($name, '\\') ? substr($name, 1)
            : (($imports[$parts[0]] ?? $ns . $parts[0]) . (isset($parts[1]) ? '\\' . $parts[1] : ''));
        $refs[$ref] = 'body';
    }
    if ($node instanceof FunctionCallNode && $node->callee() instanceof NameNode
        && $node->callee()->name() === '\\boot') {
        // The FL-06 entry point produces an Orders factory.
        $refs['EstimateOrder'] = 'boot';
    }
    foreach ($node->children() as $child) {
        references($child, $ns, $imports, $refs);
    }
}

function discover(array $files): array
{
    $parser = new PhpParser();
    $config = new ParseConfig(bind: false, typeCheck: false, targetVersion: PhpVersion::Php84);
    $scanner = new FileScanner();
    $types = [];
    foreach ($files as $file) {
        $result = $parser->parse(file_get_contents($file), $config);
        if (!$result->ast || $result->diagnostics->errors()) {
            problem('syntax', basename($file));
        }
        $ns = '';
        $imports = [];
        $first = true;
        foreach ($result->ast->children() as $node) {
            if ($node instanceof NamespaceNode) {
                $ns = $node->name() . '\\';
            }
            foreach ($node instanceof UseGroupNode ? $node->uses() : [$node] as $use) {
                if ($use instanceof UseNode) {
                    $imports[$use->alias() ?? basename(str_replace('\\', '/', $use->name()))] = $use->name();
                }
            }
            if (!$node instanceof ClassNode && !$node instanceof InterfaceNode) {
                continue;
            }
            $name = $ns . $node->name();
            if ($first && !$scanner->scan([$file])->hasClass($name)) {
                problem('discovery', $name);
            }
            $first = false;
            if (isset($types[$name])) {
                problem('duplicate', $name);
            }
            $refs = [];
            references($node, $ns, $imports, $refs);
            $types[$name] = ['file'=>$file, 'refs'=>$refs, 'args'=>[]];
        }
    }
    return $types;
}

function typeName(?ReflectionType $type, string $name): string
{
    if (!$type instanceof ReflectionNamedType || $type->allowsNull()) {
        problem('type', $name);
    }
    return $type->getName();
}

function inventory(): array
{
    $root = __DIR__ . '/../modular';
    $files = array_diff(glob("$root/*.php"), ["$root/test.php", "$root/bench.php"]);
    $types = discover([...glob(__DIR__ . '/../signatures/Orders/*.php'), ...$files]);
    require_once __DIR__ . '/../compiled/boot.php';
    boot('compiled');
    require_once "$root/Pricing.php";
    foreach ($files as $file) {
        require_once $file;
    }
    return reflectTypes($types);
}

function reflectTypes(array $types): array
{
    foreach ($types as $name => &$entry) {
        $class = new ReflectionClass($name);
        if ($class->getFileName() !== realpath($entry['file'])) {
            problem('source', $name);
        }
        foreach ($class->getInterfaceNames() as $interface) {
            $entry['refs'][$interface] = 'implements';
        }
        foreach ($class->getConstructor()?->getParameters() ?? [] as $arg) {
            if ($arg->isVariadic() || $arg->isPassedByReference()) {
                problem('parameter', $name, $arg->name);
            }
            $entry['args'][$arg->name] = typeName($arg->getType(), $name);
        }
        foreach ($class->getProperties() as $property) {
            $entry['refs'][typeName($property->getType(), $name)] ??= 'property';
        }
        if ($class->hasMethod('handle')) {
            $method = $class->getMethod('handle');
            if (!$method->isPublic() || $method->getNumberOfParameters() !== 1) {
                problem('handler', $name);
            }
            $entry['stage'] = [typeName($method->getParameters()[0]->getType(), $name),
                typeName($method->getReturnType(), $name)];
        }
    }
    return $types;
}
