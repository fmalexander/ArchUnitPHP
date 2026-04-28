<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

/**
 * @template OWNER
 */
interface HasOwner
{
    /**
     * @return OWNER
     */
    public function getOwner(): mixed;
}
