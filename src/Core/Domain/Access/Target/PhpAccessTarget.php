<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\Properties\HasFullName;
use ArchUnitPhp\Core\Domain\Properties\HasName;

/**
 * The thing a `PhpAccess` is pointing at: a method, a property, a constant,
 * a class itself, or — when the receiver couldn't be statically resolved — an
 * unresolved placeholder. Mirrors `AccessTarget.java`.
 *
 * `getOwner()` is the class-like containing the targeted member; it is `null`
 * when the named target FQCN is not in the imported set (the access is still
 * recorded — callers can read `getOwnerFqcn()` and `getName()` for diagnostics).
 *
 * `resolveMember()` returns the actual `PhpMember` instance when it can be
 * located in the imported model, otherwise `null` — matching Java's
 * `Optional.empty()` for genuine misses (typo, deleted method, magic call).
 */
abstract class PhpAccessTarget implements HasName, HasFullName
{
    public function __construct(
        protected readonly string $name,
        protected readonly ?PhpClassLike $owner,
        protected readonly string $ownerFqcn,
        protected readonly string $fullName,
    ) {
    }

    #[\Override]
    final public function getName(): string
    {
        return $this->name;
    }

    final public function getOwner(): ?PhpClassLike
    {
        return $this->owner;
    }

    /**
     * Raw FQCN of the owning class, even when the class isn't in the imported
     * set (in which case `getOwner()` is `null`). For `PhpClassTarget` this
     * equals the target's own FQCN.
     */
    final public function getOwnerFqcn(): string
    {
        return $this->ownerFqcn;
    }

    #[\Override]
    final public function getFullName(): string
    {
        return $this->fullName;
    }

    /**
     * The actual member, if it could be located in the imported model.
     * Returns `null` when:
     * - the owning class isn't in the imported set;
     * - the member doesn't exist in the (imported) class hierarchy (genuine miss);
     * - the access resolves to a magic-method declarer (`__call`/`__get`/...) —
     *   in that case, the access record itself flags `isMagic()`.
     */
    public function resolveMember(): ?PhpMember
    {
        return null;
    }

    public function isUnresolved(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return sprintf('<%s>', $this->fullName);
    }
}
