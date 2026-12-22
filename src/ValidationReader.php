<?php

namespace CuteApi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use ReflectionMethod;
use ReflectionNamedType;

final class ValidationReader
{
    private array $cache = [];

    // Only inspect source. Constructing a FormRequest could run application logic.
    public function read(Route $route): array
    {
        if (!$class = $route->getControllerClass()) {
            return [[], 'No controller signature'];
        }
        try {
            $method = new ReflectionMethod($class, $route->getActionMethod());
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                if ($type instanceof ReflectionNamedType && is_subclass_of($type->getName(), FormRequest::class)) {
                    $request = $type->getName();
                    return $this->cache[$request] ??= $this->extract(new ReflectionMethod($request, 'rules'));
                }
            }
        } catch (\ReflectionException | \PhpParser\Error | \ErrorException $e) {
            return [[], 'Source unavailable. Document rules manually.'];
        }
        return [[], 'No typed FormRequest detected'];
    }

    private function extract(ReflectionMethod $method): array
    {
        $dynamic = [[], 'Dynamic rules. Document them manually.'];
        if (!$file = $method->getFileName()) {
            return $dynamic;
        }
        $tree = (new ParserFactory)->createForHostVersion()->parse(file_get_contents($file));
        $node = (new NodeFinder)->findFirst($tree ?? [], fn ($n) =>
            $n instanceof Node\Stmt\ClassMethod && $n->name->toString() === 'rules'
            && $n->getStartLine() <= $method->getStartLine() && $n->getEndLine() === $method->getEndLine());
        $statements = $node?->stmts ?? [];
        if (count($statements) !== 1 || !$statements[0] instanceof Node\Stmt\Return_
            || !$statements[0]->expr instanceof Node\Expr\Array_) {
            return $dynamic;
        }
        $fields = [];
        $partial = false;
        foreach ($statements[0]->expr->items as $item) {
            if (!$item?->key instanceof Node\Scalar\String_) {
                $partial = true;
                continue;
            }
            $rules = $item->value instanceof Node\Expr\Array_
                ? array_map(fn ($i) => $i?->value, $item->value->items) : [$item->value];
            $parts = [];
            foreach ($rules as $rule) {
                if ($rule instanceof Node\Scalar\String_) {
                    $parts[] = $rule->value;
                } else {
                    $parts[] = '[dynamic]';
                    $partial = true;
                }
            }
            $fields['request.'.$item->key->value] = implode('|', $parts);
        }
        return [$fields, $partial ? 'Partial FormRequest. Check dynamic rules.' : 'FormRequest'];
    }
}
