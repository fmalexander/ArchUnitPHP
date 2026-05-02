<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\OptionKeyByClass;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Inverse of `DoNotIncludeTests`: keeps only locations that look like tests —
 * any path under a `test`/`tests`/`Test`/`Tests` directory segment, plus any
 * file ending in `Test.php`. Drops everything else.
 *
 * Useful for architecture rules that target the test layer itself (e.g.
 * "tests must reside in the project's test namespace", "no test depends on
 * production internal namespaces").
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[OnlyIncludeTests]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class OnlyIncludeTests implements ImportOption
{
    use OptionKeyByClass;

    private const TEST_DIRECTORY_PATTERN = '#(^|/)(?:test|tests|Test|Tests)/#';

    #[\Override]
    public function apply(Location $location): bool
    {
        $relative = $location->relativePath;
        if (RegexValidator::match(self::TEST_DIRECTORY_PATTERN, $relative)) {
            return true;
        }
        if (str_ends_with($relative, 'Test.php')) {
            return true;
        }
        return false;
    }
}
