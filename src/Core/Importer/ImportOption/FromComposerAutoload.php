<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\Internal\ComposerAutoloadResolver;
use ArchUnitPhp\Core\Importer\Location;

/**
 * Resolves a `composer.json`'s autoload section to a set of root directories
 * and accepts only locations under those roots.
 */
final class FromComposerAutoload implements ImportOption
{
    /** @var list<string> */
    private readonly array $directories;

    public function __construct(string $composerJsonPath, bool $includeDev = false)
    {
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
}
