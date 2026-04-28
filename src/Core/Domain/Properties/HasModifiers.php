<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\PhpModifier;

interface HasModifiers
{
    /**
     * @return list<PhpModifier>
     */
    public function getModifiers(): array;
}
