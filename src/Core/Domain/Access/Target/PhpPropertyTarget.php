<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpProperty;

/**
 * Target of a property access (read or write; static or instance). The
 * read/write distinction lives on the `PhpPropertyAccess` / `PhpStaticPropertyAccess`
 * subclass, not the target.
 */
final class PhpPropertyTarget extends PhpAccessTarget
{
    public function __construct(
        string $name,
        ?PhpClassLike $owner,
        string $ownerFqcn,
        string $fullName,
        private readonly ?PhpProperty $resolved,
    ) {
        parent::__construct($name, $owner, $ownerFqcn, $fullName);
    }

    #[\Override]
    public function resolveMember(): ?PhpMember
    {
        return $this->resolved;
    }

    public function resolveProperty(): ?PhpProperty
    {
        return $this->resolved;
    }
}
