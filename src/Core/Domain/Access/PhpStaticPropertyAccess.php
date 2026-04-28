<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Static property fetch: `Foo::$p`, `static::$p`, `self::$p`, `parent::$p`.
 * Read vs. write encoded in `getKind()`.
 */
final class PhpStaticPropertyAccess extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpMethod $origin,
        PhpAccessTarget $target,
        PhpAccessKind $kind,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
    ) {
        if ($kind !== PhpAccessKind::STATIC_PROPERTY_READ && $kind !== PhpAccessKind::STATIC_PROPERTY_WRITE) {
            throw new \InvalidArgumentException(sprintf(
                'PhpStaticPropertyAccess requires STATIC_PROPERTY_READ or STATIC_PROPERTY_WRITE, got %s.',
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

    public function isRead(): bool
    {
        return $this->accessKind === PhpAccessKind::STATIC_PROPERTY_READ;
    }

    public function isWrite(): bool
    {
        return $this->accessKind === PhpAccessKind::STATIC_PROPERTY_WRITE;
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return $this->isWrite() ? 'sets static' : 'gets static';
    }
}
