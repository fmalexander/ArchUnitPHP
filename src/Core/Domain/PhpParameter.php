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
    ) {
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
}
