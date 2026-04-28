<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

/**
 * Marker for things that can carry PHP attributes (`#[...]`).
 * "Annotated" in Java ArchUnit; we keep the name for parity with the Java vocabulary.
 */
interface CanBeAnnotated
{
    public function isAnnotatedWith(string $attributeFqcn): bool;
}
