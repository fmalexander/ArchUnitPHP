<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Behavioral switch (not a path filter): when present in the option set, the
 * importer skips parsing `@var` / `@param` / `@return` / `@throws` docblocks for
 * receiver-type resolution.
 *
 * Phase A's first-pass importer doesn't yet consume this; the access visitor
 * in Session 2 reads it via `ImportOptions::ignoresDocblockTypes()`.
 */
final class IgnoreDocblockTypes implements ImportOption
{
    #[\Override]
    public function apply(Location $location): bool
    {
        return true;
    }
}
