<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Keep only locations whose relative path matches one of the given regex patterns.
 */
final class OnlyIncludePath implements ImportOption
{
    /** @var list<non-empty-string> */
    private readonly array $patterns;

    public function __construct(string ...$patterns)
    {
        if ($patterns === []) {
            throw new \InvalidArgumentException('OnlyIncludePath requires at least one pattern.');
        }
        $validated = [];
        foreach ($patterns as $pattern) {
            RegexValidator::validate($pattern, 'OnlyIncludePath');
            /** @var non-empty-string $pattern */
            $validated[] = $pattern;
        }
        $this->patterns = $validated;
    }

    #[\Override]
    public function apply(Location $location): bool
    {
        foreach ($this->patterns as $pattern) {
            if (RegexValidator::match($pattern, $location->relativePath)) {
                return true;
            }
        }
        return false;
    }
}
