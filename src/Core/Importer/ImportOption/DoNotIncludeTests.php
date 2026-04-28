<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Excludes locations under any directory segment named `test`, `tests`,
 * or `Test`/`Tests`, and any file ending in `Test.php`.
 */
final class DoNotIncludeTests implements ImportOption
{
    private const TEST_DIRECTORY_PATTERN = '#(^|/)(?:test|tests|Test|Tests)/#';

    #[\Override]
    public function apply(Location $location): bool
    {
        $relative = $location->relativePath;
        if (RegexValidator::match(self::TEST_DIRECTORY_PATTERN, $relative)) {
            return false;
        }
        if (str_ends_with($relative, 'Test.php')) {
            return false;
        }
        return true;
    }
}
