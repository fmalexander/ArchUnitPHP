<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\Type\PhpType;

interface HasThrowsClause
{
    /**
     * The list of exception types declared as thrown.
     * In PHP this comes from `@throws` docblocks (no native syntax).
     *
     * @return list<PhpType>
     */
    public function getThrowsDeclarations(): array;
}
