<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\OptionKeyByClass;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Excludes locations under any `vendor/` directory.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[DoNotIncludeVendor]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class DoNotIncludeVendor implements ImportOption
{
    use OptionKeyByClass;

    private const VENDOR_DIRECTORY_PATTERN = '#(^|/)vendor/#';

    #[\Override]
    public function apply(Location $location): bool
    {
        return !RegexValidator::match(self::VENDOR_DIRECTORY_PATTERN, $location->relativePath);
    }
}
