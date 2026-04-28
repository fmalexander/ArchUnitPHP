<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\PhpAttribute;

interface HasAnnotations extends CanBeAnnotated
{
    /**
     * @return list<PhpAttribute>
     */
    public function getAttributes(): array;

    /**
     * @return list<PhpAttribute>
     */
    public function getAttributesOfType(string $attributeFqcn): array;
}
