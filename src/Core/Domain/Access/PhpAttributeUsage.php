<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `#[Foo]` attribute usage on a class, method, property, parameter, etc.
 * `origin` is the enclosing method when the attribute is on a method, property,
 * or parameter inside one; `null` when the attribute is on the class itself.
 */
final class PhpAttributeUsage extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        ?PhpMethod $origin,
        PhpAccessTarget $target,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
    ) {
        parent::__construct(
            $originOwner,
            $origin,
            $target,
            PhpAccessKind::ATTRIBUTE_USAGE,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'is annotated with';
    }
}
