<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * `?Foo` — decorator over a single inner type, distinct from `Foo|null` even though
 * the runtime semantics are equivalent. Preserving the syntactic distinction lets
 * `getName()` round-trip the source verbatim.
 */
final readonly class PhpNullableType implements PhpType
{
    public function __construct(public PhpType $inner)
    {
        if ($inner instanceof self) {
            throw new \InvalidArgumentException('Nullable cannot wrap a nullable.');
        }
        if ($inner === PhpPrimitiveType::NULL) {
            throw new \InvalidArgumentException('Nullable of `null` is meaningless.');
        }
    }

    public function getInner(): PhpType
    {
        return $this->inner;
    }

    #[\Override]
    public function getName(): string
    {
        return '?' . $this->inner->getName();
    }

    #[\Override]
    public function getErasure(): array
    {
        return $this->inner->getErasure();
    }

    #[\Override]
    public function getAllInvolvedRawTypes(): array
    {
        return $this->inner->getAllInvolvedRawTypes();
    }

    #[\Override]
    public function isNullable(): bool
    {
        return true;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->getName();
    }
}
