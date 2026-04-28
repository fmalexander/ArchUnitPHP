<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;

/**
 * Target of a method call, static method call, method reference, or
 * `new`-without-class-only-target (when the constructor exists). Full name
 * format: `Owner\Class::name(Type1, Type2)`.
 */
final class PhpMethodTarget extends PhpAccessTarget
{
    public function __construct(
        string $name,
        ?PhpClassLike $owner,
        string $ownerFqcn,
        string $fullName,
        private readonly ?PhpMethod $resolved,
    ) {
        parent::__construct($name, $owner, $ownerFqcn, $fullName);
    }

    #[\Override]
    public function resolveMember(): ?PhpMember
    {
        return $this->resolved;
    }

    public function resolveMethod(): ?PhpMethod
    {
        return $this->resolved;
    }
}
