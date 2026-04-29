<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\CanBeAnnotated;
use ArchUnitPhp\Core\Domain\Properties\HasAnnotations;
use ArchUnitPhp\Core\Domain\Properties\HasName;
use ArchUnitPhp\Core\Domain\Properties\HasType;
use ArchUnitPhp\Core\Domain\Type\PhpType;

/**
 * A method/function parameter. Carries its name, declared type, and any attributes.
 * Default-value information is captured as the source-text literal (not evaluated).
 *
 * The `owner` / `index` back-pointers are populated by `PhpMethod`'s constructor
 * via `withOwner()`. Free-standing `PhpParameter` instances (e.g. in unit tests
 * that don't construct a method) carry `owner === null` and `index === 0`.
 */
final readonly class PhpParameter implements HasName, HasType, HasAnnotations, CanBeAnnotated
{
    /**
     * @param list<PhpAttribute> $attributes
     */
    public function __construct(
        public string $name,
        public PhpType $type,
        public bool $hasDefault,
        public ?string $defaultLiteral,
        public bool $isVariadic,
        public bool $isPassedByReference,
        public array $attributes,
        public ?PhpMethod $owner = null,
        public int $index = 0,
    ) {
    }

    /**
     * Returns a copy of this parameter with the given method as `owner` and
     * the given positional index. Used by `PhpMethod`'s constructor to wire
     * the back-pointer once the method instance exists.
     */
    public function withOwner(PhpMethod $owner, int $index): self
    {
        return new self(
            $this->name,
            $this->type,
            $this->hasDefault,
            $this->defaultLiteral,
            $this->isVariadic,
            $this->isPassedByReference,
            $this->attributes,
            $owner,
            $index,
        );
    }

    public function getOwner(): ?PhpMethod
    {
        return $this->owner;
    }

    public function getIndex(): int
    {
        return $this->index;
    }

    #[\Override]
    public function getName(): string
    {
        return $this->name;
    }

    #[\Override]
    public function getType(): PhpType
    {
        return $this->type;
    }

    public function hasDefault(): bool
    {
        return $this->hasDefault;
    }

    public function getDefaultLiteral(): ?string
    {
        return $this->defaultLiteral;
    }

    public function isVariadic(): bool
    {
        return $this->isVariadic;
    }

    public function isPassedByReference(): bool
    {
        return $this->isPassedByReference;
    }

    #[\Override]
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    #[\Override]
    public function getAttributesOfType(string $attributeFqcn): array
    {
        return array_values(array_filter(
            $this->attributes,
            static fn (PhpAttribute $a): bool => $a->fqcn === $attributeFqcn,
        ));
    }

    #[\Override]
    public function isAnnotatedWith(string $attributeFqcn): bool
    {
        foreach ($this->attributes as $attribute) {
            if ($attribute->fqcn === $attributeFqcn) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    public function isMetaAnnotatedWith(string $attributeFqcn): bool
    {
        if ($this->owner === null) {
            return false;
        }
        $owningClass = $this->owner->owner;
        $registry = $owningClass->_getRegistry();
        if ($registry === null) {
            return false;
        }
        $visited = [$owningClass->fqcn => true];
        return PhpClassLike::walkMetaAnnotations($this->attributes, $attributeFqcn, $registry, $visited);
    }
}
