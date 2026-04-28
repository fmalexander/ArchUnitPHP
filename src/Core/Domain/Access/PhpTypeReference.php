<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Type reference recorded from either source-level signatures (parameter,
 * return, property, constant typehints) or docblock types (`@var`/`@param`/
 * `@return`/`@throws`). `getKind()` distinguishes the two via
 * `TYPE_REFERENCE_SIGNATURE` vs `TYPE_REFERENCE_DOCBLOCK`. Also covers the
 * `Foo::class` literal.
 *
 * `origin` may be `null` when the type appears on a property/constant signature
 * (no enclosing method body).
 */
final class PhpTypeReference extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        ?PhpMethod $origin,
        PhpAccessTarget $target,
        PhpAccessKind $kind,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
    ) {
        if ($kind !== PhpAccessKind::TYPE_REFERENCE_SIGNATURE && $kind !== PhpAccessKind::TYPE_REFERENCE_DOCBLOCK) {
            throw new \InvalidArgumentException(sprintf(
                'PhpTypeReference requires TYPE_REFERENCE_SIGNATURE or TYPE_REFERENCE_DOCBLOCK, got %s.',
                $kind->name,
            ));
        }
        parent::__construct(
            $originOwner,
            $origin,
            $target,
            $kind,
            $sourceCodeLocation,
            $declaredInLambda,
            false,
        );
    }

    public function isFromDocblock(): bool
    {
        return $this->accessKind === PhpAccessKind::TYPE_REFERENCE_DOCBLOCK;
    }

    public function isFromSignature(): bool
    {
        return $this->accessKind === PhpAccessKind::TYPE_REFERENCE_SIGNATURE;
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return $this->isFromDocblock() ? 'references type (docblock)' : 'references type';
    }
}
