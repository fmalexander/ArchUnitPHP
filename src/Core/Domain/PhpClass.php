<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

final class PhpClass extends PhpClassLike
{
    /** @var list<PhpClass> */
    private array $subclasses = [];

    private bool $subclassesBound = false;

    public readonly ?string $superclassName;
    /** @var list<string> */
    public readonly array $interfaceNames;
    /** @var list<string> */
    public readonly array $traitNames;

    /**
     * Forward inheritance edges have two parallel representations:
     * - resolved (`?PhpClass $superclass`, `list<PhpInterface> $interfaces`,
     *   `list<PhpTrait> $traits`): only entries that are in the imported set;
     *   external classes (e.g., `\Throwable`) are absent.
     * - raw FQCN names (`?string $superclassName`, `list<string> $interfaceNames`,
     *   `list<string> $traitNames`): always populated, including external classes.
     *
     * Use the resolved form when traversing into the model (e.g., walking a parent
     * chain). Use the raw FQCN form when writing predicates that need to match
     * against a known external class name.
     *
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpInterface> $interfaces
     * @param list<PhpTrait> $traits
     * @param list<string> $interfaceNames
     * @param list<string> $traitNames
     */
    public function __construct(
        string $fqcn,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        ?Source $source,
        public readonly ?PhpClass $superclass,
        public readonly array $interfaces,
        public readonly array $traits,
        ?string $superclassName = null,
        array $interfaceNames = [],
        array $traitNames = [],
    ) {
        parent::__construct($fqcn, PhpClassKind::CLASS_, $modifiers, $attributes, $sourceCodeLocation, $source);
        $this->superclassName = $superclassName !== null ? ltrim($superclassName, '\\') : null;
        $this->interfaceNames = array_map(static fn (string $n): string => ltrim($n, '\\'), $interfaceNames);
        $this->traitNames = array_map(static fn (string $n): string => ltrim($n, '\\'), $traitNames);
    }

    public function getSuperclass(): ?PhpClass
    {
        return $this->superclass;
    }

    /**
     * Raw FQCN of the parent class, including when the parent is outside the
     * imported set (e.g., `\Throwable`). Returns null if the class has no parent.
     */
    public function getSuperclassName(): ?string
    {
        return $this->superclassName;
    }

    /**
     * @return list<PhpInterface>
     */
    public function getInterfaces(): array
    {
        return $this->interfaces;
    }

    /**
     * Raw FQCNs of all directly-implemented interfaces, including external ones
     * not in the imported set (e.g., `\Stringable`).
     *
     * @return list<string>
     */
    public function getInterfaceNames(): array
    {
        return $this->interfaceNames;
    }

    /**
     * @return list<PhpTrait>
     */
    public function getTraits(): array
    {
        return $this->traits;
    }

    /**
     * Raw FQCNs of all directly-used traits, including external ones not in
     * the imported set.
     *
     * @return list<string>
     */
    public function getTraitNames(): array
    {
        return $this->traitNames;
    }

    public function getConstructor(): ?PhpMethod
    {
        return $this->tryGetMethod(PhpMethod::CONSTRUCTOR_NAME);
    }

    public function isAbstract(): bool
    {
        return in_array(PhpModifier::ABSTRACT, $this->modifiers, true);
    }

    public function isFinal(): bool
    {
        return in_array(PhpModifier::FINAL, $this->modifiers, true);
    }

    public function isReadonly(): bool
    {
        return in_array(PhpModifier::READONLY, $this->modifiers, true);
    }

    /**
     * All transitive superclasses (parent, parent's parent, …), in order from
     * the immediate parent upward. Only includes classes in the imported set —
     * the chain stops once it reaches an external (unimported) class. Use
     * `getSuperclassName()` on the topmost returned element (or on `$this` for
     * an empty list) to see the FQCN of the first external parent.
     *
     * @return list<PhpClass>
     */
    public function getAllSuperclasses(): array
    {
        $chain = [];
        $current = $this->superclass;
        while ($current !== null) {
            $chain[] = $current;
            $current = $current->superclass;
        }
        return $chain;
    }

    /**
     * All transitive implemented interfaces — direct interfaces plus their
     * extended-interface chains plus interfaces inherited via the superclass
     * chain. Limited to the imported set; deduplicated by FQCN.
     *
     * @return list<PhpInterface>
     */
    public function getAllImplementedInterfaces(): array
    {
        $seen = [];
        foreach ($this->interfaces as $direct) {
            foreach ($this->collectInterfaceClosure($direct) as $iface) {
                $seen[$iface->fqcn] = $iface;
            }
        }
        foreach ($this->getAllSuperclasses() as $ancestor) {
            foreach ($ancestor->interfaces as $direct) {
                foreach ($this->collectInterfaceClosure($direct) as $iface) {
                    $seen[$iface->fqcn] = $iface;
                }
            }
        }
        return array_values($seen);
    }

    /**
     * @return list<PhpInterface>
     */
    private function collectInterfaceClosure(PhpInterface $start): array
    {
        $result = [];
        $stack = [$start];
        while ($stack !== []) {
            $current = array_pop($stack);
            if (isset($result[$current->fqcn])) {
                continue;
            }
            $result[$current->fqcn] = $current;
            foreach ($current->extendedInterfaces as $parent) {
                $stack[] = $parent;
            }
        }
        return array_values($result);
    }

    /**
     * Reverse-dependency: the set of classes that directly extend this class.
     * Empty in Sessions 1–2; populated by `ClassGraphCreator` in Session 3.
     *
     * @return list<PhpClass>
     */
    public function getSubclasses(): array
    {
        return $this->subclasses;
    }

    /**
     * All transitive subclasses — direct subclasses, their subclasses, and so
     * on. Limited to the imported set; deduplicated by FQCN.
     *
     * @return list<PhpClass>
     */
    public function getAllSubclasses(): array
    {
        $result = [];
        $stack = $this->subclasses;
        while ($stack !== []) {
            $current = array_pop($stack);
            if (isset($result[$current->fqcn])) {
                continue;
            }
            $result[$current->fqcn] = $current;
            foreach ($current->subclasses as $sub) {
                $stack[] = $sub;
            }
        }
        return array_values($result);
    }

    /**
     * The class hierarchy chain starting from `$this` and walking up: `[$this,
     * parent, parent's parent, ...]`. Terminates at the first external
     * (unimported) class — that is, the chain only contains classes in the
     * imported set.
     *
     * @return list<PhpClass>
     */
    public function getClassHierarchy(): array
    {
        return [$this, ...$this->getAllSuperclasses()];
    }

    #[\Override]
    public function getDirectSupertypeNames(): array
    {
        $names = [];
        if ($this->superclassName !== null) {
            $names[] = $this->superclassName;
        }
        foreach ($this->interfaceNames as $name) {
            $names[] = $name;
        }
        // PHP traits are NOT supertypes — `function f(SomeTrait $x)` is invalid.
        return array_values(array_unique($names));
    }

    /**
     * @return list<PhpClassLike>
     */
    #[\Override]
    protected function getResolvedDirectSupertypes(): array
    {
        $result = [];
        if ($this->superclass !== null) {
            $result[] = $this->superclass;
        }
        foreach ($this->interfaces as $iface) {
            $result[] = $iface;
        }
        return $result;
    }

    #[\Override]
    protected function isAssignableFromInSubtypeTree(string $fqcn): bool
    {
        foreach ($this->subclasses as $sub) {
            if ($sub->fqcn === $fqcn || $sub->isAssignableFrom($fqcn)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @internal
     * @param list<PhpClass> $subclasses
     */
    public function _bindSubclasses(array $subclasses): void
    {
        if ($this->subclassesBound) {
            throw new \LogicException(sprintf('Subclasses already bound for %s.', $this->fqcn));
        }
        $this->subclasses = $subclasses;
        $this->subclassesBound = true;
    }
}
