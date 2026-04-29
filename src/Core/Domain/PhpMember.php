<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\CanBeAnnotated;
use ArchUnitPhp\Core\Domain\Properties\HasAnnotations;
use ArchUnitPhp\Core\Domain\Properties\HasModifiers;
use ArchUnitPhp\Core\Domain\Properties\HasName;
use ArchUnitPhp\Core\Domain\Properties\HasOwner;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;
use ArchUnitPhp\Core\Domain\Properties\HasVisibility;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpType;
use ArchUnitPhp\Core\Domain\Type\PhpUnionType;

/**
 * Common base for everything declared inside a class-like body: methods,
 * properties, constants, enum cases.
 *
 * @implements HasOwner<PhpClassLike>
 */
abstract class PhpMember implements
    HasName,
    HasOwner,
    HasModifiers,
    HasVisibility,
    HasSourceCodeLocation,
    HasAnnotations,
    CanBeAnnotated
{
    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     */
    public function __construct(
        public readonly string $name,
        public readonly PhpClassLike $owner,
        public readonly PhpVisibility $visibility,
        public readonly array $modifiers,
        public readonly array $attributes,
        public readonly SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    #[\Override]
    final public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return PhpClassLike
     */
    #[\Override]
    final public function getOwner(): mixed
    {
        return $this->owner;
    }

    #[\Override]
    final public function getModifiers(): array
    {
        return $this->modifiers;
    }

    #[\Override]
    final public function getVisibility(): PhpVisibility
    {
        return $this->visibility;
    }

    #[\Override]
    final public function isPublic(): bool
    {
        return $this->visibility === PhpVisibility::PUBLIC;
    }

    #[\Override]
    final public function isProtected(): bool
    {
        return $this->visibility === PhpVisibility::PROTECTED;
    }

    #[\Override]
    final public function isPrivate(): bool
    {
        return $this->visibility === PhpVisibility::PRIVATE;
    }

    final public function isStatic(): bool
    {
        return in_array(PhpModifier::STATIC, $this->modifiers, true);
    }

    final public function isAbstract(): bool
    {
        return in_array(PhpModifier::ABSTRACT, $this->modifiers, true);
    }

    final public function isFinal(): bool
    {
        return in_array(PhpModifier::FINAL, $this->modifiers, true);
    }

    #[\Override]
    final public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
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
        $registry = $this->owner->_getRegistry();
        if ($registry === null) {
            return false;
        }
        $visited = [$this->owner->fqcn => true];
        return PhpClassLike::walkMetaAnnotations($this->attributes, $attributeFqcn, $registry, $visited);
    }

    /**
     * The fully-qualified member name in the form `Owner\Class::memberName`.
     */
    public function getFullName(): string
    {
        return $this->owner->getFullName() . '::' . $this->name;
    }

    /**
     * All FQCNs that appear in this member's signature — collapsed across
     * `PhpType::getErasure()` of every type position the member exposes
     * (parameters, return type, declared `@throws`, property type, constant
     * type, etc.). Deduplicated, in declaration order. PHP attributes attached
     * to the member are NOT included here (those are tracked separately via
     * `getAttributes()`).
     *
     * @return list<string>
     */
    public function getAllInvolvedRawTypes(): array
    {
        $seen = [];
        foreach ($this->collectInvolvedTypes() as $type) {
            foreach ($type->getErasure() as $fqcn) {
                $seen[$fqcn] = true;
            }
        }
        return array_keys($seen);
    }

    /**
     * Subclasses contribute the type positions relevant to them (e.g.,
     * `PhpMethod` contributes parameters + return type + throws; `PhpProperty`
     * contributes its type; `PhpConstant` its type; `PhpEnumCase` none).
     *
     * @return list<\ArchUnitPhp\Core\Domain\Type\PhpType>
     */
    protected function collectInvolvedTypes(): array
    {
        return [];
    }

    /**
     * Access edges *to* this specific member — a filter over the owner class's
     * `getAccessesToSelf()` keeping only accesses whose target's name matches
     * this member's name and whose target type is appropriate for this member
     * kind (per `acceptsAccess()`).
     *
     * @return list<\ArchUnitPhp\Core\Domain\Access\PhpAccess>
     */
    public function getAccessesToSelf(): array
    {
        return array_values(array_filter(
            $this->owner->getAccessesToSelf(),
            fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool =>
                $a->getTarget()->getName() === $this->name && $this->acceptsAccess($a),
        ));
    }

    /**
     * `true` iff this member kind accepts accesses of the given access's target
     * type. Subclasses narrow to the concrete target type they own.
     *
     * Default rejects everything — concrete `PhpMember` subclasses must opt in.
     */
    protected function acceptsAccess(\ArchUnitPhp\Core\Domain\Access\PhpAccess $access): bool
    {
        return false;
    }
}
