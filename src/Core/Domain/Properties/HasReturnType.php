<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\Type\PhpType;

interface HasReturnType
{
    public function getReturnType(): PhpType;
}
