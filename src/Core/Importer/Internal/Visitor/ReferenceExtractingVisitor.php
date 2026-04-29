<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal\Visitor;

use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord;
use ArchUnitPhp\Core\Importer\Internal\Raw\RawClassFile;
use PhpParser\NameContext;
use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;

/**
 * Second-pass visitor that extracts class-to-class access edges from a
 * parsed PHP AST.  Must run *after* `PhpParser\NodeVisitor\NameResolver`
 * (which resolves use-imports to FQCNs and decorates class-like nodes with
 * `namespacedName`).  Holds a live reference to the resolver's `NameContext`
 * so identifier names recovered from docblocks can be translated into the
 * same use-table as the surrounding code.
 *
 * **What we do not do.**
 * - No type inference. A receiver is resolved only when its static type is
 *   declared (typed param, typed property, typed `@var`/`@param`, literal
 *   `new Foo()`, `self`/`static`/`parent`/`Foo::`).
 * - No flow analysis (`$x = new Foo(); $x->m()` does not resolve).
 * - No traversal into property-hook bodies (PHP 8.4 hooks are surfaced as
 *   data on `PhpProperty`; their bodies are deferred to Phase B+).
 * - Receiver chains past depth 1 are not resolved: `$this->a->b->m()` returns
 *   an unresolved record on the `m()` call even when `a` and `b`'s declared
 *   types are statically known.
 *
 * **Dynamic dispatch — explicit unresolvable contract.** PHP supports several
 * constructs whose target cannot be determined statically without inference
 * we deliberately do not perform. The visitor's contract is to never silently
 * guess; instead it emits records that downstream consumers can recognize:
 * - `$this->{$name}()` / `$obj->$method()` / `Foo::$method()` — emits a
 *   `METHOD_CALL` record with `targetName = null` and `isDynamic = true`.
 * - `instanceof $var` — emits no record (the class reference doesn't exist).
 * - `new $className()` — emits an `INSTANTIATION` record with
 *   `targetOwnerFqcn = null`, `targetName = '__construct'`, `isDynamic = true`.
 * - `throw $existing` (no `new`) — emits no `THROW` record; the upstream
 *   `TYPE_REFERENCE` for `$existing`'s declared type covers the dependency.
 * - `($closure)()` / `($arr['fn'])()` — not method calls, no record emitted.
 * - Nullsafe `$x?->m()` is treated identically to `$x->m()`. Phase B may
 *   surface a separate flag if rules need to discriminate.
 *
 * **What we emit.** One `RawAccessRecord` per syntactic access. Records are
 * grouped per declared class-like into `RawClassFile` instances, retrievable
 * via `getResults()` after traversal completes.  Classes without any access
 * records still get an empty `RawClassFile` so the importer can walk all
 * declared FQCNs uniformly.
 *
 * @internal
 */
final class ReferenceExtractingVisitor extends NodeVisitorAbstract
{
    private readonly NameContext $nameContext;

    private readonly DocblockTypeExtractor $docblocks;

    private readonly ResolverContext $context;

    /** @var list<RawClassFile> */
    private array $results = [];

    /** @var list<RawAccessRecord> Accumulator for the *currently active* class-like. */
    private array $currentRecords = [];

    /**
     * Snapshots taken on entering nested class-likes (anonymous classes).
     * Each frame: [snapshot, accumulated-records-for-outer-class, outer-class-fqcn].
     *
     * @var list<array{0: array{0: ?string, 1: ?string, 2: ?string, 3: array<string, string>, 4: array<string, string>, 5: int}, 1: list<RawAccessRecord>, 2: ?string, 3: string}>
     */
    private array $classScopeStack = [];

    /** @var array<int, true> spl_object_id of nodes appearing on the LHS of an assignment. */
    private array $writeLhsNodeIds = [];

    /** @var list<array<string, string>> stack of variable-type frames for closures/arrow-fns. */
    private array $variableTypeFrames = [];

    public function __construct(
        NameContext $nameContext,
        DocblockTypeExtractor $docblocks,
        string $filePath,
        bool $ignoresDocblockTypes = false,
    ) {
        $this->nameContext = $nameContext;
        $this->docblocks = $docblocks;
        $this->context = new ResolverContext();
        $this->context->filePath = $filePath;
        $this->context->ignoresDocblockTypes = $ignoresDocblockTypes;
    }

    /**
     * @return list<RawClassFile>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    #[\Override]
    public function enterNode(Node $node)
    {
        // ---------- write-context propagation (must run before per-node handlers) ----------
        // For `$obj->p[$i] = $v`, $node->var is an ArrayDimFetch wrapping the
        // PropertyFetch we actually want to mark. Walk past ArrayDimFetch only —
        // not PropertyFetch (because `$obj->a->b = 1` writes `b`, not `a`).
        if ($node instanceof Node\Expr\Assign
            || $node instanceof Node\Expr\AssignOp
            || $node instanceof Node\Expr\AssignRef
        ) {
            $this->markWriteTarget($node->var);
        }
        if ($node instanceof Node\Expr\PreInc
            || $node instanceof Node\Expr\PreDec
            || $node instanceof Node\Expr\PostInc
            || $node instanceof Node\Expr\PostDec
        ) {
            $this->markWriteTarget($node->var);
        }

        // ---------- class-like scope ----------
        if ($node instanceof Node\Stmt\Class_
            || $node instanceof Node\Stmt\Interface_
            || $node instanceof Node\Stmt\Trait_
            || $node instanceof Node\Stmt\Enum_
        ) {
            $this->enterClassLike($node);
            return null;
        }

        // ---------- code-unit scope (methods only — closures/arrow-fns stay in the enclosing method) ----------
        if ($node instanceof Node\Stmt\ClassMethod) {
            $this->enterMethod($node);
            return null;
        }

        // Properties: type references (signature + docblock) and attributes.
        if ($node instanceof Node\Stmt\Property) {
            $this->visitProperty($node);
            return null;
        }

        // Class constants: type references (signature) and attributes.
        if ($node instanceof Node\Stmt\ClassConst) {
            $this->visitClassConst($node);
            return null;
        }

        // Trait use inside a class body: emit TRAIT_USE per used trait.
        if ($node instanceof Node\Stmt\TraitUse) {
            foreach ($node->traits as $traitName) {
                $this->emitClassLevel(
                    PhpAccessKind::TRAIT_USE,
                    $traitName->toString(),
                    $traitName->getStartLine(),
                );
            }
            return null;
        }

        // Local docblock-driven type updates: `/** @var Foo $x */` attached to a statement.
        if ($node instanceof Node\Stmt && $this->context->isInMethod()) {
            $this->absorbVarDocblock($node);
        }

        // Closures + arrow functions: lambda depth + variable scope frame.
        if ($node instanceof Node\Expr\Closure || $node instanceof Node\Expr\ArrowFunction) {
            $this->enterLambda($node);
            return null;
        }

        // ---------- inside method bodies: emit access records ----------
        if (!$this->context->isInMethod()) {
            return null;
        }

        if ($node instanceof Node\Expr\MethodCall) {
            $this->visitMethodCall($node, isStatic: false, isNullsafe: false);
            return null;
        }
        if ($node instanceof Node\Expr\NullsafeMethodCall) {
            $this->visitMethodCall($node, isStatic: false, isNullsafe: true);
            return null;
        }
        if ($node instanceof Node\Expr\StaticCall) {
            $this->visitStaticCall($node);
            return null;
        }
        if ($node instanceof Node\Expr\New_) {
            $this->visitNew($node);
            return null;
        }
        if ($node instanceof Node\Expr\PropertyFetch) {
            $this->visitPropertyFetch($node, isStatic: false);
            return null;
        }
        if ($node instanceof Node\Expr\NullsafePropertyFetch) {
            $this->visitPropertyFetch($node, isStatic: false);
            return null;
        }
        if ($node instanceof Node\Expr\StaticPropertyFetch) {
            $this->visitPropertyFetch($node, isStatic: true);
            return null;
        }
        if ($node instanceof Node\Expr\ClassConstFetch) {
            $this->visitClassConstFetch($node);
            return null;
        }
        if ($node instanceof Node\Expr\Instanceof_) {
            $this->visitInstanceof($node);
            return null;
        }
        if ($node instanceof Node\Expr\Throw_) {
            $this->visitThrow($node);
            return null;
        }

        return null;
    }

    #[\Override]
    public function leaveNode(Node $node)
    {
        if ($node instanceof Node\Stmt\Class_
            || $node instanceof Node\Stmt\Interface_
            || $node instanceof Node\Stmt\Trait_
            || $node instanceof Node\Stmt\Enum_
        ) {
            $this->leaveClassLike();
            return null;
        }
        if ($node instanceof Node\Stmt\ClassMethod) {
            $this->context->leaveMethod();
            return null;
        }
        if ($node instanceof Node\Expr\Closure || $node instanceof Node\Expr\ArrowFunction) {
            $this->leaveLambda();
            return null;
        }
        return null;
    }

    // --------------------------------------------------------------- class-like

    private function enterClassLike(Node\Stmt\ClassLike $node): void
    {
        // Push outer scope onto the stack: we may be entering an anonymous class
        // declared inside another class's method.
        $outerSnapshot = $this->context->snapshotClassScope();
        $this->classScopeStack[] = [
            $outerSnapshot,
            $this->currentRecords,
            $this->context->currentClassFqcn,
            $this->context->filePath,
        ];
        $this->currentRecords = [];

        $fqcn = $this->resolveClassLikeFqcn($node);
        $parentFqcn = null;

        if ($node instanceof Node\Stmt\Class_) {
            if ($node->extends !== null) {
                $parentFqcn = $node->extends->toString();
                $this->emitClassLevelAt(
                    PhpAccessKind::INHERITANCE,
                    $parentFqcn,
                    $fqcn,
                    $node->extends->getStartLine(),
                );
            }
            foreach ($node->implements as $iface) {
                $this->emitClassLevelAt(
                    PhpAccessKind::INHERITANCE,
                    $iface->toString(),
                    $fqcn,
                    $iface->getStartLine(),
                );
            }
        } elseif ($node instanceof Node\Stmt\Interface_) {
            foreach ($node->extends as $iface) {
                $this->emitClassLevelAt(
                    PhpAccessKind::INHERITANCE,
                    $iface->toString(),
                    $fqcn,
                    $iface->getStartLine(),
                );
            }
        } elseif ($node instanceof Node\Stmt\Enum_) {
            foreach ($node->implements as $iface) {
                $this->emitClassLevelAt(
                    PhpAccessKind::INHERITANCE,
                    $iface->toString(),
                    $fqcn,
                    $iface->getStartLine(),
                );
            }
        }

        // Pre-scan typed properties so `$this->prop->m()` inside any method resolves
        // even when the property is declared after the method in source order.
        $propertyTypes = $this->collectPropertyTypes($node);

        // Class-level attributes.
        $this->context->currentClassFqcn = $fqcn;
        $this->context->currentParentFqcn = $parentFqcn;
        $this->context->currentMethodName = null;
        $this->context->propertyTypes = $propertyTypes;
        $this->context->variableTypes = [];
        $this->context->lambdaDepth = 0;

        $this->emitAttributeGroups($node->attrGroups, atClassLevel: true, line: $node->getStartLine());
    }

    private function leaveClassLike(): void
    {
        $fqcn = $this->context->currentClassFqcn ?? '';
        if ($fqcn !== '') {
            $this->results[] = new RawClassFile($fqcn, $this->context->filePath, $this->currentRecords);
        }

        if ($this->classScopeStack !== []) {
            $frame = array_pop($this->classScopeStack);
            $this->context->restoreClassScope($frame[0]);
            $this->currentRecords = $frame[1];
            $this->context->filePath = $frame[3];
        } else {
            $this->currentRecords = [];
        }
    }

    private function resolveClassLikeFqcn(Node\Stmt\ClassLike $node): string
    {
        if ($node->namespacedName !== null) {
            return $node->namespacedName->toString();
        }
        // Anonymous class — synthesize the same FQCN shape Session 1 uses.
        $line = $node->getStartLine();
        $file = $this->context->filePath;
        return sprintf('class@anonymous%s:%d', $file !== '' ? ('\\' . $file) : '', $line);
    }

    /**
     * @return array<string, string>
     */
    private function collectPropertyTypes(Node\Stmt\ClassLike $node): array
    {
        $map = [];
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Node\Stmt\Property) {
                $signatureFqcn = $this->extractSingleNameFqcn($stmt->type);
                foreach ($stmt->props as $prop) {
                    $resolved = $signatureFqcn;
                    if ($resolved === null) {
                        $resolved = $this->extractDocblockVarFqcn($stmt->getDocComment()?->getText(), $prop->name->toString());
                    }
                    if ($resolved !== null) {
                        $map[$prop->name->toString()] = ltrim($resolved, '\\');
                    }
                }
            }
        }
        // Promoted constructor properties.
        foreach ($node->stmts as $stmt) {
            if ($stmt instanceof Node\Stmt\ClassMethod && $stmt->name->toLowerString() === '__construct') {
                foreach ($stmt->params as $param) {
                    if (!$param->isPromoted()) {
                        continue;
                    }
                    if (!$param->var instanceof Node\Expr\Variable || !is_string($param->var->name)) {
                        continue;
                    }
                    $resolved = $this->extractSingleNameFqcn($param->type);
                    if ($resolved !== null) {
                        $map[$param->var->name] = $resolved;
                    }
                }
            }
        }
        return $map;
    }

    /**
     * Pull a single class FQCN from an AST type node, when the type is exactly
     * one named class (optionally nullable).  Unions, intersections, and
     * scalars return null — they don't pin a single receiver type for the
     * "$this->prop->m()" / "$param->m()" resolution path.
     */
    private function extractSingleNameFqcn(?Node $type): ?string
    {
        if ($type === null) {
            return null;
        }
        if ($type instanceof Node\NullableType) {
            return $this->extractSingleNameFqcn($type->type);
        }
        if ($type instanceof Node\Name) {
            $name = $type->toString();
            if (in_array(strtolower($name), ['self', 'static', 'parent'], true)) {
                return $this->context->currentClassFqcn;
            }
            if ($this->isPrimitiveTypeName($name)) {
                return null;
            }
            return $this->resolveNameToFqcn($type);
        }
        return null;
    }

    // --------------------------------------------------------------- methods

    private function enterMethod(Node\Stmt\ClassMethod $node): void
    {
        $this->context->enterMethod($node->name->toString());

        // Variable types from typed parameters.
        foreach ($node->params as $param) {
            if (!$param->var instanceof Node\Expr\Variable || !is_string($param->var->name)) {
                continue;
            }
            $resolved = $this->extractSingleNameFqcn($param->type);
            if ($resolved !== null) {
                $this->context->variableTypes[$param->var->name] = $resolved;
            }
        }

        // Docblock-driven additions (only if not ignored).
        $docblock = $node->getDocComment()?->getText();
        if ($docblock !== null && !$this->context->ignoresDocblockTypes) {
            $parsed = $this->docblocks->parse($docblock);
            if ($parsed !== null) {
                // @param overrides only when the typed param didn't already pin the type.
                foreach ($this->docblocks->extractParamTypes($parsed) as $paramName => $type) {
                    if (!isset($this->context->variableTypes[$paramName])) {
                        $resolved = $this->resolveSingleIdentifierFqcn($type);
                        if ($resolved !== null) {
                            $this->context->variableTypes[$paramName] = $resolved;
                        }
                    }
                }
                // @param/@return/@throws → TYPE_REFERENCE_DOCBLOCK records.
                $this->emitDocblockTypeReferences($parsed, $node->getStartLine());
            }
        }

        // Method attributes.
        $this->emitAttributeGroups($node->attrGroups, atClassLevel: false, line: $node->getStartLine());

        // Param attributes + signature TYPE_REFERENCE.
        foreach ($node->params as $param) {
            $this->emitAttributeGroups($param->attrGroups, atClassLevel: false, line: $param->getStartLine());
            $this->emitTypeReferenceFromAstType($param->type, $param->getStartLine(), atClassLevel: false);
        }
        $this->emitTypeReferenceFromAstType($node->returnType, $node->getStartLine(), atClassLevel: false);
    }

    // --------------------------------------------------------------- properties / constants

    private function visitProperty(Node\Stmt\Property $node): void
    {
        $this->emitAttributeGroups($node->attrGroups, atClassLevel: true, line: $node->getStartLine());
        $this->emitTypeReferenceFromAstType($node->type, $node->getStartLine(), atClassLevel: true);

        $docblock = $node->getDocComment()?->getText();
        if ($docblock === null || $this->context->ignoresDocblockTypes) {
            return;
        }
        $parsed = $this->docblocks->parse($docblock);
        if ($parsed === null) {
            return;
        }
        // Property-level @var (often without a variable name) → TYPE_REFERENCE_DOCBLOCK.
        foreach ($parsed->getVarTagValues() as $tag) {
            $this->emitTypeReferenceFromDocblockType($tag->type, $node->getStartLine());
        }
    }

    private function visitClassConst(Node\Stmt\ClassConst $node): void
    {
        $this->emitAttributeGroups($node->attrGroups, atClassLevel: true, line: $node->getStartLine());
        if ($node->type !== null) {
            $this->emitTypeReferenceFromAstType($node->type, $node->getStartLine(), atClassLevel: true);
        }
    }

    private function absorbVarDocblock(Node\Stmt $stmt): void
    {
        if ($this->context->ignoresDocblockTypes) {
            return;
        }
        $docblock = $stmt->getDocComment()?->getText();
        if ($docblock === null) {
            return;
        }
        $parsed = $this->docblocks->parse($docblock);
        if ($parsed === null) {
            return;
        }
        foreach ($parsed->getVarTagValues() as $tag) {
            $varName = ltrim($tag->variableName, '$');
            if ($varName === '') {
                continue;
            }
            $resolved = $this->resolveSingleIdentifierFqcn($tag->type);
            if ($resolved !== null) {
                $this->context->variableTypes[$varName] = $resolved;
            }
        }
    }

    // --------------------------------------------------------------- method calls

    private function visitMethodCall(Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall $node, bool $isStatic, bool $isNullsafe): void
    {
        $kind = $node->isFirstClassCallable() ? PhpAccessKind::METHOD_REFERENCE : PhpAccessKind::METHOD_CALL;
        $methodName = $node->name instanceof Node\Identifier ? $node->name->toString() : null;
        $isDynamic = $methodName === null;

        [$receiverFqcn, $receiverExpr, $isMagic] = $this->resolveInstanceReceiver($node->var, $methodName);

        $this->currentRecords[] = new RawAccessRecord(
            kind: $kind,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: $receiverFqcn,
            targetName: $methodName,
            receiverExpression: $receiverExpr,
            isMagic: $isMagic,
            isDynamic: $isDynamic,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    private function visitStaticCall(Node\Expr\StaticCall $node): void
    {
        $kind = $node->isFirstClassCallable() ? PhpAccessKind::METHOD_REFERENCE : PhpAccessKind::METHOD_CALL;
        $methodName = $node->name instanceof Node\Identifier ? $node->name->toString() : null;
        $isDynamic = $methodName === null;

        $receiverFqcn = $this->resolveStaticReceiverClass($node->class);
        $receiverExpr = $node->class instanceof Node\Name ? $node->class->toString() : null;

        $this->currentRecords[] = new RawAccessRecord(
            kind: $kind,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: $receiverFqcn,
            targetName: $methodName,
            receiverExpression: $receiverExpr,
            isMagic: false,
            isDynamic: $isDynamic,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- new

    private function visitNew(Node\Expr\New_ $node): void
    {
        // Anonymous-class instantiations are handled by the class-like scope visit.
        if ($node->class instanceof Node\Stmt\Class_) {
            return;
        }
        if ($node->class instanceof Node\Name) {
            $fqcn = ltrim($node->class->toString(), '\\');
            $this->currentRecords[] = new RawAccessRecord(
                kind: PhpAccessKind::INSTANTIATION,
                originFqcn: $this->context->currentClassFqcn ?? '',
                originMember: $this->context->currentMethodName,
                targetOwnerFqcn: $fqcn,
                targetName: '__construct',
                receiverExpression: $node->class->toString(),
                isMagic: false,
                isDynamic: false,
                isDeclaredInLambda: $this->context->isDeclaredInLambda(),
                sourceCodeLocation: $this->locationAt($node->getStartLine()),
            );
            return;
        }
        // `new $varHoldingClassName()` etc. → unresolved.
        $this->currentRecords[] = new RawAccessRecord(
            kind: PhpAccessKind::INSTANTIATION,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: null,
            targetName: '__construct',
            receiverExpression: null,
            isMagic: false,
            isDynamic: true,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- property fetch

    private function visitPropertyFetch(Node\Expr\PropertyFetch|Node\Expr\NullsafePropertyFetch|Node\Expr\StaticPropertyFetch $node, bool $isStatic): void
    {
        if ($isStatic) {
            assert($node instanceof Node\Expr\StaticPropertyFetch);
            $propName = $node->name instanceof Node\VarLikeIdentifier ? $node->name->toString() : null;
            $isDynamic = $propName === null;
            $receiverFqcn = $this->resolveStaticReceiverClass($node->class);
            $receiverExpr = $node->class instanceof Node\Name ? $node->class->toString() : null;
            $kind = isset($this->writeLhsNodeIds[spl_object_id($node)])
                ? PhpAccessKind::STATIC_PROPERTY_WRITE
                : PhpAccessKind::STATIC_PROPERTY_READ;
        } else {
            assert($node instanceof Node\Expr\PropertyFetch || $node instanceof Node\Expr\NullsafePropertyFetch);
            $propName = $node->name instanceof Node\Identifier ? $node->name->toString() : null;
            $isDynamic = $propName === null;
            [$receiverFqcn, $receiverExpr] = $this->resolveInstanceReceiverForProperty($node->var);
            $kind = isset($this->writeLhsNodeIds[spl_object_id($node)])
                ? PhpAccessKind::PROPERTY_WRITE
                : PhpAccessKind::PROPERTY_READ;
        }

        $isMagic = false;
        if (!$isStatic && $receiverFqcn === null && !$isDynamic) {
            // Phase A: cannot tell magic vs unresolved without a class graph.
            // Session 3 marks magic accesses by inspecting the resolved target class.
        }

        $this->currentRecords[] = new RawAccessRecord(
            kind: $kind,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: $receiverFqcn,
            targetName: $propName,
            receiverExpression: $receiverExpr,
            isMagic: $isMagic,
            isDynamic: $isDynamic,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- ::const / ::class

    private function visitClassConstFetch(Node\Expr\ClassConstFetch $node): void
    {
        $constName = $node->name instanceof Node\Identifier ? $node->name->toString() : null;
        $receiverFqcn = $this->resolveStaticReceiverClass($node->class);
        $receiverExpr = $node->class instanceof Node\Name ? $node->class->toString() : null;

        if ($constName === 'class') {
            // `Foo::class` is a type reference, not a constant access.
            if ($receiverFqcn !== null) {
                $this->currentRecords[] = new RawAccessRecord(
                    kind: PhpAccessKind::TYPE_REFERENCE_SIGNATURE,
                    originFqcn: $this->context->currentClassFqcn ?? '',
                    originMember: $this->context->currentMethodName,
                    targetOwnerFqcn: $receiverFqcn,
                    targetName: null,
                    receiverExpression: $receiverExpr,
                    isMagic: false,
                    isDynamic: false,
                    isDeclaredInLambda: $this->context->isDeclaredInLambda(),
                    sourceCodeLocation: $this->locationAt($node->getStartLine()),
                );
            }
            return;
        }

        $this->currentRecords[] = new RawAccessRecord(
            kind: PhpAccessKind::CONSTANT_ACCESS,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: $receiverFqcn,
            targetName: $constName,
            receiverExpression: $receiverExpr,
            isMagic: false,
            isDynamic: $constName === null,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- instanceof

    private function visitInstanceof(Node\Expr\Instanceof_ $node): void
    {
        if (!$node->class instanceof Node\Name) {
            return; // dynamic instanceof — not a static class reference
        }
        $this->currentRecords[] = new RawAccessRecord(
            kind: PhpAccessKind::INSTANCEOF,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: ltrim($node->class->toString(), '\\'),
            targetName: null,
            receiverExpression: $node->class->toString(),
            isMagic: false,
            isDynamic: false,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- throw

    private function visitThrow(Node\Expr\Throw_ $node): void
    {
        if (!$node->expr instanceof Node\Expr\New_) {
            return;
        }
        if (!$node->expr->class instanceof Node\Name) {
            return;
        }
        $this->currentRecords[] = new RawAccessRecord(
            kind: PhpAccessKind::THROW,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: $this->context->currentMethodName,
            targetOwnerFqcn: $this->resolveNameToFqcn($node->expr->class),
            targetName: null,
            receiverExpression: $node->expr->class->toString(),
            isMagic: false,
            isDynamic: false,
            isDeclaredInLambda: $this->context->isDeclaredInLambda(),
            sourceCodeLocation: $this->locationAt($node->getStartLine()),
        );
    }

    // --------------------------------------------------------------- attributes

    /**
     * @param array<Node\AttributeGroup> $attrGroups
     */
    private function emitAttributeGroups(array $attrGroups, bool $atClassLevel, int $line): void
    {
        foreach ($attrGroups as $group) {
            foreach ($group->attrs as $attr) {
                $this->currentRecords[] = new RawAccessRecord(
                    kind: PhpAccessKind::ATTRIBUTE_USAGE,
                    originFqcn: $this->context->currentClassFqcn ?? '',
                    originMember: $atClassLevel ? null : $this->context->currentMethodName,
                    targetOwnerFqcn: ltrim($attr->name->toString(), '\\'),
                    targetName: null,
                    receiverExpression: $attr->name->toString(),
                    isMagic: false,
                    isDynamic: false,
                    isDeclaredInLambda: false,
                    sourceCodeLocation: $this->locationAt($attr->getStartLine() > 0 ? $attr->getStartLine() : $line),
                );
            }
        }
    }

    // --------------------------------------------------------------- type references

    private function emitTypeReferenceFromAstType(?Node $type, int $line, bool $atClassLevel): void
    {
        if ($type === null) {
            return;
        }
        foreach ($this->collectAstTypeNames($type) as $fqcn) {
            $this->currentRecords[] = new RawAccessRecord(
                kind: PhpAccessKind::TYPE_REFERENCE_SIGNATURE,
                originFqcn: $this->context->currentClassFqcn ?? '',
                originMember: $atClassLevel ? null : $this->context->currentMethodName,
                targetOwnerFqcn: $fqcn,
                targetName: null,
                receiverExpression: $fqcn,
                isMagic: false,
                isDynamic: false,
                isDeclaredInLambda: false,
                sourceCodeLocation: $this->locationAt($line),
            );
        }
    }

    /**
     * @return list<string>
     */
    private function collectAstTypeNames(Node $type): array
    {
        if ($type instanceof Node\Name) {
            $name = $type->toString();
            if (in_array(strtolower($name), ['self', 'static', 'parent'], true)) {
                return [];
            }
            if ($this->isPrimitiveTypeName($name)) {
                return [];
            }
            return [ltrim($name, '\\')];
        }
        if ($type instanceof Node\NullableType) {
            return $this->collectAstTypeNames($type->type);
        }
        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            $collected = [];
            foreach ($type->types as $member) {
                foreach ($this->collectAstTypeNames($member) as $name) {
                    $collected[$name] = true;
                }
            }
            return array_keys($collected);
        }
        if ($type instanceof Node\Identifier) {
            // Built-in scalar names like `int`, `string`, `void`.
            return [];
        }
        return [];
    }

    private function isPrimitiveTypeName(string $name): bool
    {
        $lower = strtolower($name);
        return in_array($lower, [
            'int', 'integer',
            'float', 'double',
            'string',
            'bool', 'boolean',
            'true', 'false',
            'array',
            'callable',
            'iterable',
            'object',
            'mixed',
            'void',
            'never',
            'null',
            'resource',
        ], true);
    }

    private function emitTypeReferenceFromDocblockType(TypeNode $type, int $line): void
    {
        foreach (DocblockTypeExtractor::flattenIdentifiers($type) as $identifier) {
            $resolved = $this->resolveIdentifierViaUseTable($identifier);
            if ($resolved !== null) {
                $this->currentRecords[] = new RawAccessRecord(
                    kind: PhpAccessKind::TYPE_REFERENCE_DOCBLOCK,
                    originFqcn: $this->context->currentClassFqcn ?? '',
                    originMember: $this->context->currentMethodName,
                    targetOwnerFqcn: $resolved,
                    targetName: null,
                    receiverExpression: $identifier,
                    isMagic: false,
                    isDynamic: false,
                    isDeclaredInLambda: false,
                    sourceCodeLocation: $this->locationAt($line),
                );
            }
        }
    }

    private function emitDocblockTypeReferences(PhpDocNode $node, int $line): void
    {
        foreach ($this->docblocks->extractParamTypes($node) as $type) {
            $this->emitTypeReferenceFromDocblockType($type, $line);
        }
        $return = $this->docblocks->extractReturnType($node);
        if ($return !== null) {
            $this->emitTypeReferenceFromDocblockType($return, $line);
        }
        foreach ($this->docblocks->extractThrowsTypes($node) as $thrown) {
            $this->emitTypeReferenceFromDocblockType($thrown, $line);
        }
    }

    // --------------------------------------------------------------- receiver resolution

    /**
     * @return array{0: ?string, 1: ?string, 2: bool} [resolvedFqcn, receiverExpression, isMagic]
     */
    private function resolveInstanceReceiver(Node\Expr $receiver, ?string $methodName): array
    {
        // `$this->m()`
        if ($receiver instanceof Node\Expr\Variable && $receiver->name === 'this') {
            return [$this->context->resolveSelf(), '$this', false];
        }
        // `$param->m()` with typed param or `/** @var T $x */` resolution.
        if ($receiver instanceof Node\Expr\Variable && is_string($receiver->name)) {
            $name = $receiver->name;
            return [$this->context->variableTypes[$name] ?? null, '$' . $name, false];
        }
        // `$this->prop->m()`
        if ($receiver instanceof Node\Expr\PropertyFetch
            && $receiver->var instanceof Node\Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier
        ) {
            $propName = $receiver->name->toString();
            return [$this->context->propertyTypes[$propName] ?? null, '$this->' . $propName, false];
        }
        // `(new Foo())->m()`
        if ($receiver instanceof Node\Expr\New_ && $receiver->class instanceof Node\Name) {
            return [$this->resolveNameToFqcn($receiver->class), 'new ' . $receiver->class->toString(), false];
        }
        return [null, null, false];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveInstanceReceiverForProperty(Node\Expr $receiver): array
    {
        if ($receiver instanceof Node\Expr\Variable && $receiver->name === 'this') {
            return [$this->context->resolveSelf(), '$this'];
        }
        if ($receiver instanceof Node\Expr\Variable && is_string($receiver->name)) {
            return [$this->context->variableTypes[$receiver->name] ?? null, '$' . $receiver->name];
        }
        if ($receiver instanceof Node\Expr\PropertyFetch
            && $receiver->var instanceof Node\Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier
        ) {
            $propName = $receiver->name->toString();
            return [$this->context->propertyTypes[$propName] ?? null, '$this->' . $propName];
        }
        return [null, null];
    }

    private function resolveStaticReceiverClass(Node $class): ?string
    {
        if (!$class instanceof Node\Name) {
            return null;
        }
        $name = $class->toString();
        $lower = strtolower($name);
        if ($lower === 'self' || $lower === 'static') {
            return $this->context->resolveSelf();
        }
        if ($lower === 'parent') {
            return $this->context->resolveParent();
        }
        return $this->resolveNameToFqcn($class);
    }

    /**
     * Resolve a `Node\Name` to its fully-qualified form via the live
     * `NameContext`.  Required for nodes traversed *into* by visitors before
     * `NameResolver` has had a chance to mutate them in-place — typically
     * children of nodes whose parent is being entered (e.g., `Expr\New_`
     * inside `Expr\MethodCall::var`, or `Stmt\Property::type` during a
     * pre-scan from `enterClassLike`).
     *
     * For names that are already fully qualified (or that NameResolver has
     * already replaced) this is idempotent — `getResolvedClassName` returns
     * the FQ form unchanged.
     */
    private function resolveNameToFqcn(Node\Name $name): string
    {
        if (in_array(strtolower($name->toString()), ['self', 'static', 'parent'], true)) {
            return $name->toString();
        }
        try {
            $resolved = $this->nameContext->getResolvedClassName($name);
        } catch (\Throwable) {
            return ltrim($name->toString(), '\\');
        }
        return ltrim($resolved->toString(), '\\');
    }

    private function resolveSingleIdentifierFqcn(TypeNode $type): ?string
    {
        $identifier = DocblockTypeExtractor::trySingleIdentifier($type);
        if ($identifier === null) {
            return null;
        }
        return $this->resolveIdentifierViaUseTable($identifier);
    }

    private function resolveIdentifierViaUseTable(string $identifier): ?string
    {
        // Already FQ?
        if (str_starts_with($identifier, '\\')) {
            return ltrim($identifier, '\\');
        }
        try {
            $resolved = $this->nameContext->getResolvedClassName(new Node\Name($identifier));
        } catch (\Throwable) {
            return null;
        }
        return ltrim($resolved->toString(), '\\');
    }

    private function extractDocblockVarFqcn(?string $docblock, string $variableName): ?string
    {
        if ($docblock === null || $this->context->ignoresDocblockTypes) {
            return null;
        }
        $parsed = $this->docblocks->parse($docblock);
        if ($parsed === null) {
            return null;
        }
        $type = $this->docblocks->extractVarType($parsed, $variableName);
        if ($type === null) {
            // Fall back to unnamed @var (typical on properties).
            $type = $this->docblocks->extractVarType($parsed);
        }
        if ($type === null) {
            return null;
        }
        return $this->resolveSingleIdentifierFqcn($type);
    }

    // --------------------------------------------------------------- lambdas

    private function enterLambda(Node\Expr\Closure|Node\Expr\ArrowFunction $node): void
    {
        $this->context->enterLambda();
        $this->variableTypeFrames[] = $this->context->variableTypes;
        $newFrame = $this->context->variableTypes;
        // Override with the lambda's own typed params.
        foreach ($node->params as $param) {
            if (!$param->var instanceof Node\Expr\Variable || !is_string($param->var->name)) {
                continue;
            }
            $resolved = $this->extractSingleNameFqcn($param->type);
            if ($resolved !== null) {
                $newFrame[$param->var->name] = $resolved;
            } else {
                unset($newFrame[$param->var->name]);
            }
        }
        $this->context->variableTypes = $newFrame;
    }

    private function leaveLambda(): void
    {
        if ($this->variableTypeFrames !== []) {
            $this->context->variableTypes = array_pop($this->variableTypeFrames);
        }
        $this->context->leaveLambda();
    }

    // --------------------------------------------------------------- helpers

    private function markWriteTarget(Node\Expr $lhs): void
    {
        while ($lhs instanceof Node\Expr\ArrayDimFetch) {
            $lhs = $lhs->var;
        }
        $this->writeLhsNodeIds[spl_object_id($lhs)] = true;
    }

    private function emitClassLevel(PhpAccessKind $kind, string $targetFqcn, int $line): void
    {
        $normalized = ltrim($targetFqcn, '\\');
        $this->currentRecords[] = new RawAccessRecord(
            kind: $kind,
            originFqcn: $this->context->currentClassFqcn ?? '',
            originMember: null,
            targetOwnerFqcn: $normalized,
            targetName: null,
            // receiverExpression normalized to canonical FQCN form so
            // `getDescription()` strings stay consistent regardless of whether
            // the source wrote `\Foo\Bar` or `Bar` (resolved through `use`).
            receiverExpression: $normalized,
            isMagic: false,
            isDynamic: false,
            isDeclaredInLambda: false,
            sourceCodeLocation: $this->locationAt($line),
        );
    }

    /**
     * Emit a class-level record using a specific origin FQCN — used during
     * `enterClassLike()` before `currentClassFqcn` is committed.
     */
    private function emitClassLevelAt(PhpAccessKind $kind, string $targetFqcn, string $originFqcn, int $line): void
    {
        $normalized = ltrim($targetFqcn, '\\');
        $this->currentRecords[] = new RawAccessRecord(
            kind: $kind,
            originFqcn: $originFqcn,
            originMember: null,
            targetOwnerFqcn: $normalized,
            targetName: null,
            receiverExpression: $normalized,
            isMagic: false,
            isDynamic: false,
            isDeclaredInLambda: false,
            sourceCodeLocation: $this->locationAt($line),
        );
    }

    private function locationAt(int $line): SourceCodeLocation
    {
        return new SourceCodeLocation($this->context->filePath, max($line, 0));
    }
}
