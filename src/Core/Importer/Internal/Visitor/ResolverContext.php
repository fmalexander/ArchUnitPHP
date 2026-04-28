<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal\Visitor;

/**
 * Mutable scope state tracked by `ReferenceExtractingVisitor` as it descends
 * into class-likes and methods.  The visitor pushes/pops nothing — there is
 * exactly one active class scope (PHP forbids nested class declarations except
 * for anonymous classes, which we treat as their own scopes via push/pop) and
 * exactly one active method scope (PHP forbids nested function declarations
 * inside methods; closures and arrow functions don't open a new code unit).
 *
 * The context owns three classes of resolution data:
 *
 * 1. **Class scope** — current FQCN, parent FQCN (for `parent::` resolution),
 *    typed property map (for `$this->prop->m()`).
 * 2. **Method scope** — current method name, typed parameter map.
 * 3. **Variable type map** — declared types from typed parameters and
 *    `/** @var Foo $x * /` docblocks.  No type inference; missing entries mean
 *    the receiver is unresolvable for Phase A.
 *
 * Lambda nesting depth is tracked separately so accesses can be flagged with
 * `isDeclaredInLambda` even though the origin code unit is the enclosing
 * method.
 *
 * @internal
 */
final class ResolverContext
{
    public ?string $currentClassFqcn = null;

    public ?string $currentParentFqcn = null;

    public ?string $currentMethodName = null;

    /** @var array<string, string> property name → declared FQCN of typed property */
    public array $propertyTypes = [];

    /** @var array<string, string> variable name (no leading $) → declared FQCN */
    public array $variableTypes = [];

    public int $lambdaDepth = 0;

    public string $filePath = '';

    public bool $ignoresDocblockTypes = false;

    public function isInClass(): bool
    {
        return $this->currentClassFqcn !== null;
    }

    public function isInMethod(): bool
    {
        return $this->currentMethodName !== null;
    }

    public function isDeclaredInLambda(): bool
    {
        return $this->lambdaDepth > 0;
    }

    public function enterMethod(string $methodName): void
    {
        $this->currentMethodName = $methodName;
        $this->variableTypes = [];
    }

    public function leaveMethod(): void
    {
        $this->currentMethodName = null;
        $this->variableTypes = [];
    }

    public function enterLambda(): void
    {
        $this->lambdaDepth++;
    }

    public function leaveLambda(): void
    {
        if ($this->lambdaDepth > 0) {
            $this->lambdaDepth--;
        }
    }

    /**
     * Snapshot the current state so it can be restored after visiting a nested
     * scope (an anonymous class, principally).  Members are returned in a
     * positional tuple — the caller passes the same tuple back to
     * `restoreClassScope()` once the nested scope is left.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: array<string, string>, 4: array<string, string>, 5: int}
     */
    public function snapshotClassScope(): array
    {
        return [
            $this->currentClassFqcn,
            $this->currentParentFqcn,
            $this->currentMethodName,
            $this->propertyTypes,
            $this->variableTypes,
            $this->lambdaDepth,
        ];
    }

    /**
     * @param array{0: ?string, 1: ?string, 2: ?string, 3: array<string, string>, 4: array<string, string>, 5: int} $snapshot
     */
    public function restoreClassScope(array $snapshot): void
    {
        [
            $this->currentClassFqcn,
            $this->currentParentFqcn,
            $this->currentMethodName,
            $this->propertyTypes,
            $this->variableTypes,
            $this->lambdaDepth,
        ] = $snapshot;
    }

    public function resolveSelf(): ?string
    {
        return $this->currentClassFqcn;
    }

    public function resolveStatic(): ?string
    {
        // Phase A models `static::` the same as `self::` — late static binding
        // is a runtime concept the static graph cannot meaningfully resolve.
        return $this->currentClassFqcn;
    }

    public function resolveParent(): ?string
    {
        return $this->currentParentFqcn;
    }
}
