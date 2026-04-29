<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal\Visitor;

use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\CallableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\ConditionalTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IntersectionTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\ObjectShapeNode;
use PHPStan\PhpDocParser\Ast\Type\OffsetAccessTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Wraps `phpstan/phpdoc-parser` to pull `@var` / `@param` / `@return` /
 * `@throws` types out of a doc-comment string.  Returns plain identifier
 * names; FQCN resolution against the file's `use` table is the visitor's
 * job (it holds the live `NameContext` from `NameResolver`).
 *
 * Phase A scope: surface every class-name referenced in a docblock so the
 * visitor can emit `TYPE_REFERENCE_DOCBLOCK` raw access records, plus support
 * receiver resolution from `@var`/`@param`.  Generics, conditional types,
 * array shapes, and other higher-order constructs flatten down to their
 * outermost identifier names — they're not first-class in Phase A.
 *
 * The parser instances are reusable across files.
 *
 * @internal
 */
final class DocblockTypeExtractor
{
    /** @var array<string, true> */
    private const PRIMITIVE_NAMES = [
        'int' => true, 'integer' => true,
        'float' => true, 'double' => true, 'number' => true,
        'string' => true,
        'bool' => true, 'boolean' => true,
        'true' => true, 'false' => true,
        'array' => true, 'iterable' => true, 'list' => true,
        'object' => true,
        'callable' => true, 'callable-string' => true, 'callable-array' => true,
        'mixed' => true, 'void' => true, 'never' => true,
        'null' => true,
        'resource' => true,
        'self' => true, 'static' => true, 'parent' => true,
        '$this' => true, 'this' => true,
        'numeric' => true, 'numeric-string' => true,
        'scalar' => true,
        'class-string' => true, 'literal-string' => true, 'lowercase-string' => true,
        'non-empty-string' => true, 'non-empty-array' => true, 'non-empty-list' => true,
        'positive-int' => true, 'negative-int' => true,
        'array-key' => true, 'key-of' => true, 'value-of' => true,
    ];

    private readonly Lexer $lexer;

    private readonly PhpDocParser $parser;

    private readonly LoggerInterface $logger;

    public function __construct(?LoggerInterface $logger = null)
    {
        $config = new ParserConfig([]);
        $this->lexer = new Lexer($config);
        $constExprParser = new ConstExprParser($config);
        $typeParser = new TypeParser($config, $constExprParser);
        $this->parser = new PhpDocParser($config, $typeParser, $constExprParser);
        $this->logger = $logger ?? new NullLogger();
    }

    public function parse(?string $docComment): ?PhpDocNode
    {
        if ($docComment === null || $docComment === '') {
            return null;
        }
        try {
            $tokens = new TokenIterator($this->lexer->tokenize($docComment));
            return $this->parser->parse($tokens);
        } catch (\Throwable $t) {
            // Malformed docblock: degrade gracefully — treat as no info, but
            // log so users hunting "why isn't my rule firing?" can find it.
            $this->logger->debug('Failed to parse docblock: {error}', [
                'error' => $t->getMessage(),
                'docblock' => $docComment,
            ]);
            return null;
        }
    }

    /**
     * Return the `@var` type for the given variable name (without leading `$`),
     * or — if the docblock has a single unnamed `@var Foo` form (typical on
     * properties) — that type when `$variableName` is null.
     */
    public function extractVarType(PhpDocNode $node, ?string $variableName = null): ?TypeNode
    {
        foreach ($node->getVarTagValues() as $tag) {
            $tagVar = ltrim($tag->variableName, '$');
            if ($variableName === null) {
                if ($tagVar === '') {
                    return $tag->type;
                }
                continue;
            }
            if ($tagVar === $variableName) {
                return $tag->type;
            }
        }
        return null;
    }

    /**
     * @return array<string, TypeNode> parameter name (no `$` prefix) → type node
     */
    public function extractParamTypes(PhpDocNode $node): array
    {
        $result = [];
        foreach ($node->getParamTagValues() as $tag) {
            $name = ltrim($tag->parameterName, '$');
            if ($name !== '') {
                $result[$name] = $tag->type;
            }
        }
        return $result;
    }

    public function extractReturnType(PhpDocNode $node): ?TypeNode
    {
        $tags = $node->getReturnTagValues();
        return $tags !== [] ? $tags[0]->type : null;
    }

    /**
     * @return list<TypeNode>
     */
    public function extractThrowsTypes(PhpDocNode $node): array
    {
        $result = [];
        foreach ($node->getThrowsTagValues() as $tag) {
            $result[] = $tag->type;
        }
        return $result;
    }

    /**
     * Flatten a TypeNode to the list of class-name identifiers it references.
     * Primitives (`int`, `string`, `void`, `mixed`, …) and the `self`/`static`/
     * `parent`/`$this` placeholders are filtered out — those are not class
     * references for the access-graph.  Generic outer types (`Collection<Foo>`)
     * contribute the outer name; the inner names are reached by recursing into
     * the generic's argument list.
     *
     * @return list<string>
     */
    public static function flattenIdentifiers(TypeNode $type): array
    {
        $collected = [];
        self::collectIdentifiers($type, $collected);
        return array_values(array_unique($collected));
    }

    /**
     * @param array<int, string> $into
     */
    private static function collectIdentifiers(TypeNode $type, array &$into): void
    {
        if ($type instanceof IdentifierTypeNode) {
            $name = $type->name;
            if (!isset(self::PRIMITIVE_NAMES[strtolower($name)])) {
                $into[] = $name;
            }
            return;
        }
        if ($type instanceof UnionTypeNode || $type instanceof IntersectionTypeNode) {
            foreach ($type->types as $member) {
                self::collectIdentifiers($member, $into);
            }
            return;
        }
        if ($type instanceof NullableTypeNode || $type instanceof ArrayTypeNode) {
            self::collectIdentifiers($type->type, $into);
            return;
        }
        if ($type instanceof GenericTypeNode) {
            self::collectIdentifiers($type->type, $into);
            foreach ($type->genericTypes as $member) {
                self::collectIdentifiers($member, $into);
            }
            return;
        }
        if ($type instanceof CallableTypeNode) {
            self::collectIdentifiers($type->identifier, $into);
            self::collectIdentifiers($type->returnType, $into);
            foreach ($type->parameters as $param) {
                self::collectIdentifiers($param->type, $into);
            }
            return;
        }
        if ($type instanceof ConditionalTypeNode) {
            self::collectIdentifiers($type->subjectType, $into);
            self::collectIdentifiers($type->targetType, $into);
            self::collectIdentifiers($type->if, $into);
            self::collectIdentifiers($type->else, $into);
            return;
        }
        if ($type instanceof ArrayShapeNode) {
            foreach ($type->items as $item) {
                self::collectIdentifiers($item->valueType, $into);
            }
            return;
        }
        if ($type instanceof ObjectShapeNode) {
            foreach ($type->items as $item) {
                self::collectIdentifiers($item->valueType, $into);
            }
            return;
        }
        if ($type instanceof OffsetAccessTypeNode) {
            self::collectIdentifiers($type->type, $into);
            self::collectIdentifiers($type->offset, $into);
            return;
        }
        // ConstTypeNode, ThisTypeNode, InvalidTypeNode: nothing class-shaped to harvest.
    }

    /**
     * If `$type` is a single (possibly nullable) `IdentifierTypeNode`, return
     * its name.  Used for receiver-type resolution: `/** @var Foo $x * /` is
     * the only docblock shape that drives method-call resolution.  Anything
     * more elaborate (union, intersection, generic) doesn't pin a single
     * receiver type and is treated as unresolvable.
     */
    public static function trySingleIdentifier(TypeNode $type): ?string
    {
        if ($type instanceof NullableTypeNode) {
            return self::trySingleIdentifier($type->type);
        }
        if ($type instanceof IdentifierTypeNode) {
            return $type->name;
        }
        return null;
    }
}
