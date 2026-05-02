<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\OptionKeyByClass;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Excludes locations under any directory segment named `test`, `tests`,
 * or `Test`/`Tests`, and any file ending in `Test.php`.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[DoNotIncludeTests]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class DoNotIncludeTests implements ImportOption
{
    use OptionKeyByClass;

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
