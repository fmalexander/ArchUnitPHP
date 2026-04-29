<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * Late-bound type placeholders: `self`, `static`, `parent`. They reference
 * the enclosing class context rather than a fixed FQCN, so they are *not*
 * `PhpClassType`s — resolution happens at access-tracking time.
 */
enum PhpSelfType: string implements PhpType
{
    case SELF = 'self';
    case STATIC_ = 'static';
    case PARENT = 'parent';

    #[\Override]
    public function getName(): string
    {
        return $this->value;
    }

    #[\Override]
    public function getErasure(): array
    {
        return [];
    }

    #[\Override]
    public function getAllInvolvedRawTypes(): array
    {
        return [];
    }

    #[\Override]
    public function isNullable(): bool
    {
        return false;
    }
}
