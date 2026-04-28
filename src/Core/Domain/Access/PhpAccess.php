<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Abstract base for the access-edge graph: every method call, property access,
 * `new`, type reference, etc. between code units inside the imported set is
 * recorded as a `PhpAccess` instance.
 *
 * Phase A Sessions 1–2: the type exists; concrete subclasses (`PhpMethodCall`,
 * `PhpPropertyAccess`, etc.) and population happen in Session 3. Until then
 * `PhpClassLike::getAccessesFromSelf()` returns `[]`.
 */
abstract class PhpAccess implements HasSourceCodeLocation
{
    public function __construct(
        public readonly PhpMethod $origin,
        public readonly SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    public function getOrigin(): PhpMethod
    {
        return $this->origin;
    }

    public function getOriginOwner(): PhpClassLike
    {
        return $this->origin->getOwner();
    }

    public function getLineNumber(): int
    {
        return $this->sourceCodeLocation->getLineNumber();
    }

    #[\Override]
    public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }
}
