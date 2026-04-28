<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Static method call: `Foo::m()`, `static::m()`, `parent::m()`, `self::m()`.
 */
final class PhpStaticMethodCall extends PhpAccess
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
            PhpAccessKind::METHOD_CALL,
            $sourceCodeLocation,
            $declaredInLambda,
            $magic,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'calls static method';
    }
}
