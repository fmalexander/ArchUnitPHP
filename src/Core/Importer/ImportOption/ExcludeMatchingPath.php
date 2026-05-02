<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Exclude locations whose relative path matches the given regex pattern.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[ExcludeMatchingPath('#^Generated/#')]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class ExcludeMatchingPath implements ImportOption
{
    /** @var non-empty-string */
    private readonly string $pattern;

    public function __construct(string $pattern)
    {
        RegexValidator::validate($pattern, 'ExcludeMatchingPath');
        /** @var non-empty-string $pattern */
        $this->pattern = $pattern;
    }

    #[\Override]
    public function apply(Location $location): bool
    {
        return !RegexValidator::match($this->pattern, $location->relativePath);
    }

    #[\Override]
    public function canonicalKey(): string
    {
        return self::class . ':' . $this->pattern;
    }
}
