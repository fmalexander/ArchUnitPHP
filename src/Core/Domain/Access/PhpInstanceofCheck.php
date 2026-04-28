<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `$x instanceof Foo`. Only emitted when the right-hand side is a literal
 * class/interface name; `instanceof $var` is dynamic and dropped.
 */
final class PhpInstanceofCheck extends PhpAccess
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
            PhpAccessKind::INSTANCEOF,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'checks instanceof';
    }
}
