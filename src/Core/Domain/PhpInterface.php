<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

final class PhpInterface extends PhpClassLike
{
    /** @var list<PhpClassLike> */
    private array $implementors = [];

    private bool $implementorsBound = false;

    /** @var list<string> */
    public readonly array $extendedInterfaceNames;

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpInterface> $extendedInterfaces Resolved (in-scope only).
     * @param list<string> $extendedInterfaceNames Raw FQCNs (all, including external).
     */
    public function __construct(
        string $fqcn,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        ?Source $source,
        public readonly array $extendedInterfaces,
        array $extendedInterfaceNames = [],
    ) {
        parent::__construct($fqcn, PhpClassKind::INTERFACE, $modifiers, $attributes, $sourceCodeLocation, $source);
        $this->extendedInterfaceNames = array_map(static fn (string $n): string => ltrim($n, '\\'), $extendedInterfaceNames);
    }

    /**
     * @return list<PhpInterface>
     */
    public function getExtendedInterfaces(): array
    {
        return $this->extendedInterfaces;
    }

    /**
     * Raw FQCNs of all directly-extended interfaces, including external ones
     * not in the imported set.
     *
     * @return list<string>
     */
    public function getExtendedInterfaceNames(): array
    {
        return $this->extendedInterfaceNames;
    }

    /**
     * All transitive extended interfaces (direct + indirect through `extends`
     * chains). Limited to the imported set; deduplicated by FQCN.
     *
     * @return list<PhpInterface>
     */
    public function getAllExtendedInterfaces(): array
    {
        $result = [];
        $stack = $this->extendedInterfaces;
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
     * Reverse-dependency: the set of classes/enums that implement this interface.
     * Empty in Sessions 1–2.
     *
     * Note: this list is heterogeneous — when an interface `Sub` extends `$this`,
     * `Sub` also appears here alongside concrete implementing classes/enums.
     *
     * @return list<PhpClassLike>
     */
    public function getImplementors(): array
    {
        return $this->implementors;
    }

    /**
     * All transitive implementors — direct implementors, plus implementors of
     * sub-interfaces, plus subclasses of any implementing class, recursively.
     * Limited to the imported set; deduplicated by FQCN.
     *
     * @return list<PhpClassLike>
     */
    public function getAllImplementors(): array
    {
        $result = [];
        $stack = $this->implementors;
        while ($stack !== []) {
            $current = array_pop($stack);
            if (isset($result[$current->fqcn])) {
                continue;
            }
            $result[$current->fqcn] = $current;
            if ($current instanceof self) {
                foreach ($current->implementors as $impl) {
                    $stack[] = $impl;
                }
            }
            if ($current instanceof PhpClass) {
                foreach ($current->getAllSubclasses() as $sub) {
                    if (!isset($result[$sub->fqcn])) {
                        $result[$sub->fqcn] = $sub;
                    }
                }
            }
        }
        return array_values($result);
    }

    #[\Override]
    public function getDirectSupertypeNames(): array
    {
        return $this->extendedInterfaceNames;
    }

    /**
     * @return list<PhpClassLike>
     */
    #[\Override]
    protected function getResolvedDirectSupertypes(): array
    {
        return $this->extendedInterfaces;
    }

    #[\Override]
    protected function isAssignableFromInSubtypeTree(string $fqcn): bool
    {
        foreach ($this->implementors as $impl) {
            if ($impl->fqcn === $fqcn || $impl->isAssignableFrom($fqcn)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @internal
     * @param list<PhpClassLike> $implementors
     */
    public function _bindImplementors(array $implementors): void
    {
        if ($this->implementorsBound) {
            throw new \LogicException(sprintf('Implementors already bound for %s.', $this->fqcn));
        }
        $this->implementors = $implementors;
        $this->implementorsBound = true;
    }
}
