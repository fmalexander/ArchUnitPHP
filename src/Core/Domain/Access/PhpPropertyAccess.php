<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;

/**
 * Instance property fetch: `$obj->p`, `$this->p`. Read vs. write is encoded in
 * `getKind()` (`PROPERTY_READ` / `PROPERTY_WRITE`).
 */
final class PhpPropertyAccess extends PhpAccess
{
    public function __construct(
        PhpClassLike $originOwner,
        PhpMethod $origin,
        PhpAccessTarget $target,
        PhpAccessKind $kind,
        SourceCodeLocation $sourceCodeLocation,
        bool $declaredInLambda = false,
        bool $magic = false,
    ) {
        if ($kind !== PhpAccessKind::PROPERTY_READ && $kind !== PhpAccessKind::PROPERTY_WRITE) {
            throw new \InvalidArgumentException(sprintf(
                'PhpPropertyAccess requires PROPERTY_READ or PROPERTY_WRITE, got %s.',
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
            $magic,
        );
    }

    public function isRead(): bool
    {
        return $this->accessKind === PhpAccessKind::PROPERTY_READ;
    }

    public function isWrite(): bool
    {
        return $this->accessKind === PhpAccessKind::PROPERTY_WRITE;
    }

    #[\Override]
    protected function descriptionVerb(): string
    {
        return $this->isWrite() ? 'sets' : 'gets';
    }
}
