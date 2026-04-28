<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\PhpMember;

/**
 * Target of a class-constant access (`Foo::C`) or enum-case access (`Foo::CASE`).
 *
 * `::class` is *not* a constant access — it's a class-name literal, modeled by
 * `PhpTypeReference` instead.
 */
final class PhpConstantTarget extends PhpAccessTarget
{
    public function __construct(
        string $name,
        ?PhpClassLike $owner,
        string $ownerFqcn,
        string $fullName,
        private readonly PhpConstant|PhpEnumCase|null $resolved,
    ) {
        parent::__construct($name, $owner, $ownerFqcn, $fullName);
    }

    #[\Override]
    public function resolveMember(): ?PhpMember
    {
        return $this->resolved;
    }

    public function resolveConstant(): PhpConstant|PhpEnumCase|null
    {
        return $this->resolved;
    }
}
