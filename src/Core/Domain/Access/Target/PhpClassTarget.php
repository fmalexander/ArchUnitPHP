<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access\Target;

use ArchUnitPhp\Core\Domain\PhpClassLike;

/**
 * Target where the access points at a class itself rather than a member —
 * `instanceof Foo`, attribute usage `#[Foo]`, `extends`/`implements`, trait
 * usage, type references, throw new types.
 *
 * For these, `getName()`/`getFullName()` both return the FQCN; `getOwnerFqcn()`
 * also equals the FQCN; there is no member to resolve.
 */
final class PhpClassTarget extends PhpAccessTarget
{
    public function __construct(
        ?PhpClassLike $owner,
        string $fqcn,
    ) {
        parent::__construct(
            name: $fqcn,
            owner: $owner,
            ownerFqcn: $fqcn,
            fullName: $fqcn,
        );
    }
}
