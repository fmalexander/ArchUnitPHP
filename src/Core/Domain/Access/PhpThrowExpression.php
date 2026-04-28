<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * `throw new \Foo(...)`. Only emitted when the thrown expression's static type
 * is statically resolvable — typically a `new` of a literal class. `throw $e`
 * (where `$e` is an existing variable) emits no `THROW` record because the
 * underlying TYPE_REFERENCE for `$e`'s declared type covers the dependency.
 */
final class PhpThrowExpression extends PhpAccess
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
            PhpAccessKind::THROW,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return 'throws';
    }
}
