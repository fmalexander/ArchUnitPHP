<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `new Foo(...)`. Target resolves to the constructor (`PhpMethodTarget` named
 * `__construct`) when one is declared, otherwise `PhpClassTarget` for the
 * instantiated class. Anonymous-class instantiation (`new class { ... }`)
 * targets the synthesized anonymous class.
 */
final class PhpInstantiation extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpMethod $origin,
        PhpAccessTarget $target,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
    ) {
        parent::__construct(
            $originOwner,
            $origin,
            $target,
            PhpAccessKind::INSTANTIATION,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'instantiates';
    }
}
