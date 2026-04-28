<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `use SomeTrait;` inside a class, trait, or enum. Always a class-level edge
 * (`origin === null`).
 */
final class PhpTraitUse extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpAccessTarget $target,
        SourceCodeLocation $sourceCodeLocation,
    ) {
        parent::__construct(
            $originOwner,
            null,
            $target,
            PhpAccessKind::TRAIT_USE,
            $sourceCodeLocation,
            false,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'uses trait';
    }
}
