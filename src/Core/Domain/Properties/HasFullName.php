<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

interface HasFullName extends HasName
{
    public function getFullName(): string;
}
