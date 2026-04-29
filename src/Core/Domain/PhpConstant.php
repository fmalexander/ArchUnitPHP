<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasType;
use ArchUnitPhp\Core\Domain\Type\PhpType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;

/**
 * A class constant. PHP 8.3+ allows typed constants; older constants have type
 * `mixed` (we represent that as `PhpPrimitiveType::MIXED`).
 */
final class PhpConstant extends PhpMember implements HasType
{
    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     */
    public function __construct(
        string $name,
        PhpClassLike $owner,
        PhpVisibility $visibility,
        array $modifiers,
        array $attributes,
        SourceCodeLocation $sourceCodeLocation,
        public readonly PhpType $type,
        public readonly string $valueLiteral,
    ) {
        parent::__construct($name, $owner, $visibility, $modifiers, $attributes, $sourceCodeLocation);
    }

    #[\Override]
    public function getType(): PhpType
    {
        return $this->type;
    }

    public function getValueLiteral(): string
    {
        return $this->valueLiteral;
    }

    public function isTyped(): bool
    {
        return $this->type !== PhpPrimitiveType::MIXED;
    }

    /**
     * @return list<\ArchUnitPhp\Core\Domain\Type\PhpType>
     */
    #[\Override]
    protected function collectInvolvedTypes(): array
    {
        return [$this->type];
    }

    #[\Override]
    protected function acceptsAccess(\ArchUnitPhp\Core\Domain\Access\PhpAccess $access): bool
    {
        return $access->getTarget() instanceof \ArchUnitPhp\Core\Domain\Access\Target\PhpConstantTarget;
    }
}
