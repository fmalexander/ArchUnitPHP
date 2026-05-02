<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\RegexValidator;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Keep only locations whose relative path matches one of the given regex patterns.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[OnlyIncludePath('#^Domain/#')]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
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

    #[\Override]
    public function canonicalKey(): string
    {
        $sorted = $this->patterns;
        sort($sorted);
        // Length-prefixed encoding so that pattern lists like ["#a", "b#"]
        // and ["#a\0b#"] (which would collide under naive `implode("\0",
        // ...)`) produce distinct keys. Each entry becomes "<bytelen>:<bytes>".
        $parts = array_map(static fn (string $p): string => strlen($p) . ':' . $p, $sorted);
        return self::class . ':' . implode('|', $parts);
    }
}
