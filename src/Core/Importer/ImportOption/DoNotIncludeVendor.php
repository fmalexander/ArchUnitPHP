<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

final class DoNotIncludeVendor implements ImportOption
{
    private const VENDOR_DIRECTORY_PATTERN = '#(^|/)vendor/#';

    #[\Override]
    public function apply(Location $location): bool
    {
        return !RegexValidator::match(self::VENDOR_DIRECTORY_PATTERN, $location->relativePath);
    }
}
