<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Class-constant or enum-case access: `Foo::C`, `Suit::Hearts`. `Foo::class`
 * is *not* this kind — it's a `PhpTypeReference`.
 */
final class PhpConstantAccess extends PhpAccess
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
            PhpAccessKind::CONSTANT_ACCESS,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'accesses constant';
    }
}
