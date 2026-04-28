<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\Type\PhpType;

/**
 * For docblock-style template parameters (`@template T of UpperBound`).
 * Phase A only carries the data; resolution / variance is Phase B+ work.
 */
interface HasUpperBounds
{
    /**
     * @return list<PhpType>
     */
    public function getUpperBounds(): array;
}
