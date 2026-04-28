<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\SourceCodeLocation;

interface HasSourceCodeLocation
{
    public function getSourceCodeLocation(): SourceCodeLocation;
}
