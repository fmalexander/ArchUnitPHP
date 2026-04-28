<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Instance method call: `$obj->m()`, `$this->m()`, nullsafe `$obj?->m()`.
 *
 * `target` is a `PhpMethodTarget` for resolved receivers, a `PhpUnresolvedTarget`
 * when the receiver's static type couldn't be determined.
 */
final class PhpMethodCall extends PhpAccess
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
        return 'calls method';
    }
}
