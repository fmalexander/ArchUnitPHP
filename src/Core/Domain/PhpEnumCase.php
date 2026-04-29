<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * A case of a PHP 8.1 enum. Backed enums carry a `value` (string|int) literal;
 * pure enums have `value === null`.
 */
final class PhpEnumCase extends PhpMember
{
    /**
     * @param list<PhpAttribute> $attributes
     * @param string|int|null $backingValue Source-text literal for backed enums; null for pure.
     */
    public function __construct(
        string $name,
        PhpClassLike $owner,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        public readonly string|int|null $backingValue = null,
    ) {
        parent::__construct(
            $name,
            $owner,
            PhpVisibility::PUBLIC, // enum cases are always public
            [], // no modifiers
            $attributes,
            $sourceCodeLocation,
        );
    }

    public function getBackingValue(): string|int|null
    {
        return $this->backingValue;
    }

    public function isBacked(): bool
    {
        return $this->backingValue !== null;
    }

    #[\Override]
    protected function acceptsAccess(\ArchUnitPhp\Core\Domain\Access\PhpAccess $access): bool
    {
        // Enum cases are accessed syntactically as class constants
        // (`MyEnum::CASE`), so the visitor records them with PhpConstantTarget.
        return $access->getTarget() instanceof \ArchUnitPhp\Core\Domain\Access\Target\PhpConstantTarget;
    }
}
