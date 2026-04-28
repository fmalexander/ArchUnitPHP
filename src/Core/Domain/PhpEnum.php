<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;

final class PhpEnum extends PhpClassLike
{
    /** @var list<string> */
    public readonly array $implementedInterfaceNames;

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     * @param list<PhpInterface> $implementedInterfaces Resolved (in-scope only).
     * @param ?PhpPrimitiveType $backingType `null` for pure enums; `PhpPrimitiveType::INT` or `STRING` for backed.
     * @param list<string> $implementedInterfaceNames Raw FQCNs (all, including external — `\UnitEnum`/`\BackedEnum` are always external).
     */
    public function __construct(
        string $fqcn,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        ?Source $source,
        public readonly array $implementedInterfaces,
        public readonly ?PhpPrimitiveType $backingType = null,
        array $implementedInterfaceNames = [],
    ) {
        if ($backingType !== null && $backingType !== PhpPrimitiveType::INT && $backingType !== PhpPrimitiveType::STRING) {
            throw new \InvalidArgumentException(sprintf(
                'Enum backing type must be int or string, got %s.',
                $backingType->getName(),
            ));
        }
        parent::__construct($fqcn, PhpClassKind::ENUM, $modifiers, $attributes, $sourceCodeLocation, $source);
        $this->implementedInterfaceNames = array_map(static fn (string $n): string => ltrim($n, '\\'), $implementedInterfaceNames);
    }

    /**
     * @return list<PhpInterface>
     */
    public function getImplementedInterfaces(): array
    {
        return $this->implementedInterfaces;
    }

    /**
     * Raw FQCNs of all directly-implemented interfaces, including external ones
     * not in the imported set. PHP's built-in `\UnitEnum` and (for backed enums)
     * `\BackedEnum` typically appear here.
     *
     * @return list<string>
     */
    public function getImplementedInterfaceNames(): array
    {
        return $this->implementedInterfaceNames;
    }

    /**
     * All transitive implemented interfaces (direct + indirect through extended-
     * interface chains). Limited to the imported set; deduplicated by FQCN.
     *
     * @return list<PhpInterface>
     */
    public function getAllImplementedInterfaces(): array
    {
        $result = [];
        $stack = $this->implementedInterfaces;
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

    public function isBacked(): bool
    {
        return $this->backingType !== null;
    }

    public function getBackingType(): ?PhpPrimitiveType
    {
        return $this->backingType;
    }

    /**
     * @return list<PhpEnumCase>
     */
    public function getCases(): array
    {
        return array_values(array_filter(
            $this->getMembers(),
            static fn (PhpMember $m): bool => $m instanceof PhpEnumCase,
        ));
    }

    public function tryGetCase(string $name): ?PhpEnumCase
    {
        foreach ($this->getCases() as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }
        return null;
    }

    #[\Override]
    public function getDirectSupertypeNames(): array
    {
        return $this->implementedInterfaceNames;
    }

    /**
     * @return list<PhpClassLike>
     */
    #[\Override]
    protected function getResolvedDirectSupertypes(): array
    {
        return $this->implementedInterfaces;
    }

    // Enums cannot be extended; default `isAssignableFromInSubtypeTree() === false` is correct.
}
