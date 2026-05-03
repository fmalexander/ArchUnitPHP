<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\ComposerAutoloadResolver;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Resolves a `composer.json`'s autoload section to a set of root directories
 * and accepts only locations under those roots.
 *
 * Usable as a class-level attribute on Phase C `ArchTestCase` subclasses:
 * `#[FromComposerAutoload(__DIR__ . '/../composer.json')]`.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class FromComposerAutoload implements ImportOption
{
    private readonly string $composerJsonPath;

    private readonly bool $includeDev;

    /** @var list<string> */
    private readonly array $directories;

    public function __construct(string $composerJsonPath, bool $includeDev = false)
    {
        $this->composerJsonPath = $composerJsonPath;
        $this->includeDev = $includeDev;
        $this->directories = ComposerAutoloadResolver::resolveDirectories($composerJsonPath, $includeDev);
    }

    /**
     * @return list<string>
     */
    public function getDirectories(): array
    {
        return $this->directories;
    }

    #[\Override]
    public function apply(Location $location): bool
    {
        foreach ($this->directories as $dir) {
            if (str_starts_with($location->absolutePath, rtrim($dir, '/') . '/')) {
                return true;
            }
            if ($location->absolutePath === $dir) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    public function canonicalKey(): string
    {
        $real = realpath($this->composerJsonPath);
        $pathPart = $real !== false ? $real : $this->composerJsonPath;

        $sortedDirs = $this->directories;
        sort($sortedDirs);
        $dirParts = array_map(static fn (string $d): string => strlen($d) . ':' . $d, $sortedDirs);

        return self::class
            . ':' . $pathPart
            . ':' . ($this->includeDev ? '1' : '0')
            . ':' . implode('|', $dirParts);
    }
}
