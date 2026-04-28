<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `extends` or `implements` edge. The verb in the description distinguishes
 * the two: a class extending a class uses "extends"; a class implementing an
 * interface uses "implements"; an interface extending another interface uses
 * "extends"; an enum implementing an interface uses "implements".
 */
final class PhpInheritance extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpAccessTarget $target,
        SourceCodeLocation $sourceCodeLocation,
        private readonly bool $isImplements,
    ) {
        parent::__construct(
            $originOwner,
            null,
            $target,
            PhpAccessKind::INHERITANCE,
            $sourceCodeLocation,
            false,
            false,
        );
    }

    public function isImplements(): bool
    {
        return $this->isImplements;
    }

    public function isExtends(): bool
    {
        return !$this->isImplements;
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return $this->isImplements ? 'implements' : 'extends';
    }
}
