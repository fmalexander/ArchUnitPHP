<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\OptionKeyByClass;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Behavioral switch (not a path filter): when present in the option set, the
 * importer skips parsing `@var` / `@param` / `@return` / `@throws` docblocks for
 * receiver-type resolution.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[IgnoreDocblockTypes]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class IgnoreDocblockTypes implements ImportOption
{
    use OptionKeyByClass;

    #[\Override]
    public function apply(Location $location): bool
    {
        return true;
    }
}
