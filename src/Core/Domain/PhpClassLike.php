<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\CanBeAnnotated;
use ArchUnitPhp\Core\Domain\Properties\HasAnnotations;
use ArchUnitPhp\Core\Domain\Properties\HasFullName;
use ArchUnitPhp\Core\Domain\Properties\HasModifiers;
use ArchUnitPhp\Core\Domain\Properties\HasName;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;

/**
 * Common base for all PHP class-like declarations: classes, interfaces, traits, enums.
 *
 * Inheritance / usage edges (superclass, interfaces, traits, implementors,
 * subclasses, etc.) live on the concrete subclasses. Access edges
 * (`getAccessesFromSelf` etc.) are wired in Phase A's third session by
 * `ClassGraphCreator`; in Sessions 1–2 they return empty arrays.
 *
 * Cyclic data — members and reverse-dependency back-pointers — is bound in
 * separate `_bind*` methods (marked `@internal`) called by the importer's
 * builder layer once construction order allows it. After import completes,
 * the instance is effectively immutable.
 *
 * **Intentional Java drop:** PHP has no nested classes (Java's
 * `getEnclosingClass()` / inner-class hierarchy). The only nested construct is
 * `new class { }`, captured via `isAnonymous()`. No `getEnclosingClass()` /
 * `isMemberClass()` / `isLocalClass()` methods exist on this base — that is
 * deliberate.
 */
abstract class PhpClassLike implements
    HasName,
    HasFullName,
    HasModifiers,
    HasAnnotations,
    HasSourceCodeLocation,
    CanBeAnnotated
{
    /** @var list<PhpMember> */
    private array $members = [];

    private bool $membersBound = false;

    /** @var list<\ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord> */
    private array $rawAccessRecords = [];

    private bool $rawAccessRecordsBound = false;

    /** @var list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> */
    private array $accessesFromSelf = [];

    /** @var list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> */
    private array $accessesToSelf = [];

    /** @var list<\ArchUnitPhp\Core\Domain\Dependency> */
    private array $dependenciesFromSelf = [];

    /** @var list<\ArchUnitPhp\Core\Domain\Dependency> */
    private array $dependenciesToSelf = [];

    private bool $accessesBound = false;

    private ?PhpClasses $registry = null;

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     */
    public function __construct(
        public readonly string $fqcn,
        public readonly PhpClassKind $kind,
        public readonly array $modifiers,
        public readonly array $attributes,
        public readonly SourceCodeLocation $sourceCodeLocation,
        public readonly ?Source $source = null,
    ) {
    }

    #[\Override]
    final public function getName(): string
    {
        return $this->getSimpleName();
    }

    #[\Override]
    final public function getFullName(): string
    {
        return $this->fqcn;
    }

    final public function getSimpleName(): string
    {
        $position = strrpos($this->fqcn, '\\');
        if ($position === false) {
            return $this->fqcn;
        }
        return substr($this->fqcn, $position + 1);
    }

    final public function getNamespace(): PhpNamespace
    {
        return PhpNamespace::ofClassName($this->fqcn);
    }

    final public function getKind(): PhpClassKind
    {
        return $this->kind;
    }

    #[\Override]
    final public function getModifiers(): array
    {
        return $this->modifiers;
    }

    #[\Override]
    final public function getAttributes(): array
    {
        return $this->attributes;
    }

    #[\Override]
    final public function getAttributesOfType(string $attributeFqcn): array
    {
        return array_values(array_filter(
            $this->attributes,
            static fn (PhpAttribute $a): bool => $a->fqcn === $attributeFqcn,
        ));
    }

    #[\Override]
    final public function isAnnotatedWith(string $attributeFqcn): bool
    {
        foreach ($this->attributes as $attribute) {
            if ($attribute->fqcn === $attributeFqcn) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    final public function isMetaAnnotatedWith(string $attributeFqcn): bool
    {
        if ($this->registry === null) {
            return false;
        }
        $visited = [$this->fqcn => true];
        return self::walkMetaAnnotations($this->attributes, $attributeFqcn, $this->registry, $visited);
    }

    /**
     * Walk attributes recursively, looking for `$target` on any attribute class
     * (or its own attributes, transitively). `$visited` keeps cycles in check.
     *
     * @param list<PhpAttribute> $attributes
     * @param array<string, true> $visited keyed on FQCN
     * @internal
     */
    final public static function walkMetaAnnotations(
        array $attributes,
        string $target,
        PhpClasses $registry,
        array &$visited,
    ): bool {
        $target = ltrim($target, '\\');
        foreach ($attributes as $attribute) {
            $attributeFqcn = ltrim($attribute->fqcn, '\\');
            if ($attributeFqcn === $target) {
                return true;
            }
            if (isset($visited[$attributeFqcn])) {
                continue;
            }
            $visited[$attributeFqcn] = true;
            $attributeClass = $registry->tryGet($attributeFqcn);
            if ($attributeClass === null) {
                continue;
            }
            if (self::walkMetaAnnotations($attributeClass->getAttributes(), $target, $registry, $visited)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Bind the imported `PhpClasses` collection to this class-like so that
     * predicates needing cross-class lookup (`isMetaAnnotatedWith`,
     * future Phase B/D) can walk the graph. May be called at most once.
     *
     * @internal
     */
    final public function _bindRegistry(PhpClasses $registry): void
    {
        if ($this->registry !== null) {
            throw new \LogicException(sprintf('Registry already bound for %s.', $this->fqcn));
        }
        $this->registry = $registry;
    }

    /**
     * Cross-class registry — null when not yet bound by the importer (e.g.,
     * during stand-alone tests that construct a `PhpClassLike` directly).
     *
     * @internal
     */
    final public function _getRegistry(): ?PhpClasses
    {
        return $this->registry;
    }

    #[\Override]
    final public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }

    final public function getSource(): ?Source
    {
        return $this->source;
    }

    /**
     * `true` if this is an anonymous class declared via `new class { ... }`.
     * Anonymous classes get a synthetic FQCN of the form `class@anonymous\path\file.php:line`.
     */
    final public function isAnonymous(): bool
    {
        return str_contains($this->fqcn, '@anonymous');
    }

    /**
     * @return list<PhpMember>
     */
    final public function getMembers(): array
    {
        return $this->members;
    }

    /**
     * @return list<PhpMethod>
     */
    final public function getMethods(): array
    {
        return array_values(array_filter(
            $this->members,
            static fn (PhpMember $m): bool => $m instanceof PhpMethod,
        ));
    }

    final public function getMethod(string $name): PhpMethod
    {
        $method = $this->tryGetMethod($name);
        if ($method === null) {
            throw new \OutOfBoundsException(sprintf('Method %s::%s not found.', $this->fqcn, $name));
        }
        return $method;
    }

    final public function tryGetMethod(string $name): ?PhpMethod
    {
        foreach ($this->getMethods() as $method) {
            if ($method->name === $name) {
                return $method;
            }
        }
        return null;
    }

    /**
     * @return list<PhpProperty>
     */
    final public function getProperties(): array
    {
        return array_values(array_filter(
            $this->members,
            static fn (PhpMember $m): bool => $m instanceof PhpProperty,
        ));
    }

    final public function tryGetProperty(string $name): ?PhpProperty
    {
        foreach ($this->getProperties() as $property) {
            if ($property->name === $name) {
                return $property;
            }
        }
        return null;
    }

    /**
     * @return list<PhpConstant>
     */
    final public function getConstants(): array
    {
        return array_values(array_filter(
            $this->members,
            static fn (PhpMember $m): bool => $m instanceof PhpConstant,
        ));
    }

    final public function tryGetConstant(string $name): ?PhpConstant
    {
        foreach ($this->getConstants() as $constant) {
            if ($constant->name === $name) {
                return $constant;
            }
        }
        return null;
    }

    /**
     * Access edges *from* members of this class-like (method calls, property
     * accesses, instantiations, etc., made by code declared inside this class).
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpAccess>
     */
    final public function getAccessesFromSelf(): array
    {
        return $this->accessesFromSelf;
    }

    /**
     * Access edges *to* members of this class-like (other code that calls
     * methods on, accesses properties of, instantiates, this class).
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpAccess>
     */
    final public function getAccessesToSelf(): array
    {
        return $this->accessesToSelf;
    }

    /**
     * Class-to-class dependencies originating from this class-like.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Dependency>
     */
    final public function getDirectDependenciesFromSelf(): array
    {
        return $this->dependenciesFromSelf;
    }

    /**
     * Class-to-class dependencies pointing at this class-like.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Dependency>
     */
    final public function getDirectDependenciesToSelf(): array
    {
        return $this->dependenciesToSelf;
    }

    /**
     * Transitive forward dependencies — everything reachable by following
     * `getDirectDependenciesFromSelf()` from this class-like, breadth-first.
     * Self-loops and revisits short-circuit; the returned list contains one
     * `Dependency` instance per (origin, target, location, description) tuple
     * encountered along the walk. The instance's own FQCN never appears as a
     * target.
     *
     * Walks only into in-scope `PhpClassLike` targets. External targets are
     * still included as terminal `Dependency` records, but their further
     * dependencies are unreachable.
     *
     * @return list<\ArchUnitPhp\Core\Domain\Dependency>
     */
    final public function getTransitiveDependenciesFromSelf(): array
    {
        $collected = [];
        $visited = [spl_object_id($this) => true];
        $queue = [$this];

        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($current->getDirectDependenciesFromSelf() as $dependency) {
                $collected[] = $dependency;
                $target = $dependency->getTargetClass();
                $key = spl_object_id($target);
                if (isset($visited[$key])) {
                    continue;
                }
                $visited[$key] = true;
                $queue[] = $target;
            }
        }

        return $collected;
    }

    /**
     * @internal
     * @param list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $fromSelf
     * @param list<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $toSelf
     * @param list<\ArchUnitPhp\Core\Domain\Dependency> $depsFromSelf
     * @param list<\ArchUnitPhp\Core\Domain\Dependency> $depsToSelf
     */
    final public function _bindAccesses(array $fromSelf, array $toSelf, array $depsFromSelf, array $depsToSelf): void
    {
        if ($this->accessesBound) {
            throw new \LogicException(sprintf('Accesses already bound for %s.', $this->fqcn));
        }
        $this->accessesFromSelf = $fromSelf;
        $this->accessesToSelf = $toSelf;
        $this->dependenciesFromSelf = $depsFromSelf;
        $this->dependenciesToSelf = $depsToSelf;
        $this->accessesBound = true;
    }

    /**
     * Direct supertype FQCN names (parent class + directly-implemented
     * interfaces, etc., as raw strings — including external classes outside
     * the imported set). PHP traits are NOT supertypes for assignability
     * purposes (you can't typehint `function f(SomeTrait $x)`), so traits
     * never appear in this list.
     *
     * @return list<string>
     */
    abstract public function getDirectSupertypeNames(): array;

    /**
     * Resolved direct supertypes (those in the imported set). Used for
     * transitive supertype-name traversal; entries unresolvable to in-scope
     * `PhpClassLike` instances simply don't recurse — their FQCNs are still
     * captured via `getDirectSupertypeNames()`.
     *
     * @return list<PhpClassLike>
     */
    abstract protected function getResolvedDirectSupertypes(): array;

    /**
     * All transitive supertype FQCNs (the union of `getDirectSupertypeNames()`
     * of `$this` and of every resolved supertype, recursively). The instance's
     * own FQCN is excluded. Deduplicated.
     *
     * Names from external (unimported) supertypes appear only at the immediate
     * level — we can't walk into them — but that's still the right set for
     * `isAssignableTo()` against an external FQCN.
     *
     * @return list<string>
     */
    final public function getAllSupertypeNames(): array
    {
        $collected = [];
        $stack = [$this];
        $visited = [];
        while ($stack !== []) {
            $current = array_pop($stack);
            $key = spl_object_id($current);
            if (isset($visited[$key])) {
                continue;
            }
            $visited[$key] = true;

            foreach ($current->getDirectSupertypeNames() as $name) {
                $collected[$name] = true;
            }
            foreach ($current->getResolvedDirectSupertypes() as $supertype) {
                $stack[] = $supertype;
            }
        }
        return array_keys($collected);
    }

    /**
     * `true` if `$fqcn` is this class-like's own FQCN, or one of its transitive
     * supertypes (parent classes, extended/implemented interfaces). Works for
     * external FQCNs too (e.g., `\Throwable`) because raw supertype names
     * include external classes.
     */
    public function isAssignableTo(string $fqcn): bool
    {
        $fqcn = ltrim($fqcn, '\\');
        if ($this->fqcn === $fqcn) {
            return true;
        }
        return in_array($fqcn, $this->getAllSupertypeNames(), true);
    }

    /**
     * `true` if the given FQCN is this class-like itself or one of its
     * transitive subtypes (subclasses, implementors, etc.).
     *
     * Implementation walks subtypes bound via `_bindSubclasses` /
     * `_bindImplementors` / `_bindUsers`; in Phase A Sessions 1–2 those
     * bindings are empty, so this returns `true` only for the class's own FQCN.
     * Once Session 3 wires the reverse graph, the full transitive answer is
     * available.
     */
    public function isAssignableFrom(string $fqcn): bool
    {
        $fqcn = ltrim($fqcn, '\\');
        if ($this->fqcn === $fqcn) {
            return true;
        }
        return $this->isAssignableFromInSubtypeTree($fqcn);
    }

    /**
     * Subclasses override to walk their own reverse-dependency graphs.
     * Default: no subtypes (correct for traits, enums, and anything pre-Session-3).
     */
    protected function isAssignableFromInSubtypeTree(string $fqcn): bool
    {
        return false;
    }

    /**
     * Raw access records produced by `ReferenceExtractingVisitor` during the
     * importer's second pass. Phase A Session 2 only populates them; Session 3's
     * `ClassGraphCreator` reads them and produces typed `PhpAccess` instances
     * for `getAccessesFromSelf()`.
     *
     * @internal
     * @return list<\ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord>
     */
    final public function _getRawAccessRecords(): array
    {
        return $this->rawAccessRecords;
    }

    /**
     * Bind raw access records to this class-like. May be called at most once.
     *
     * @internal
     * @param list<\ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord> $records
     */
    final public function _bindRawAccessRecords(array $records): void
    {
        if ($this->rawAccessRecordsBound) {
            throw new \LogicException(sprintf('Raw access records already bound for %s.', $this->fqcn));
        }
        $this->rawAccessRecords = $records;
        $this->rawAccessRecordsBound = true;
    }

    /**
     * Bind members to this class-like. May be called at most once. Marked `@internal`;
     * intended for the importer's builder layer.
     *
     * @internal
     * @param list<PhpMember> $members
     */
    final public function _bindMembers(array $members): void
    {
        if ($this->membersBound) {
            throw new \LogicException(sprintf('Members already bound for %s.', $this->fqcn));
        }
        foreach ($members as $member) {
            if ($member->getOwner() !== $this) {
                throw new \LogicException(sprintf(
                    'Member %s claims owner %s but is being bound to %s.',
                    $member->getName(),
                    $member->getOwner()->getFullName(),
                    $this->fqcn,
                ));
            }
        }
        $this->members = $members;
        $this->membersBound = true;
    }
}
