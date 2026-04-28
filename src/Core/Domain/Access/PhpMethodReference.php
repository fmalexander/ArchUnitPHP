<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * First-class callable syntax: `$obj->m(...)`, `Foo::m(...)`, `$this->m(...)`.
 * Distinct from a method *call* — the closure is created but not invoked.
 */
final class PhpMethodReference extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpMethod $origin,
        PhpAccessTarget $target,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
        bool $magic = false,
    ) {
        parent::__construct(
            $originOwner,
            $origin,
            $target,
            PhpAccessKind::METHOD_REFERENCE,
            $sourceCodeLocation,
            $declaredInLambda,
            $magic,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'references method';
    }
}
