<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit\Internal;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\ImportOptions;

/**
 * Test-substitutable seam between `ClassCache` and the real
 * `ClassFileImporter`. Mirrors Java's `CacheClassFileImporter` pattern:
 * `ClassCacheTest` subclasses this and counts invocations to assert hit/miss
 * behavior without touching the filesystem.
 *
 * @internal
 */
class CacheClassFileImporter
{
    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $importOptions
     */
    public function importClasses(array $paths, array $importOptions): PhpClasses
    {
        if ($paths === []) {
            return new PhpClasses([]);
        }
        return (new ClassFileImporter(new ImportOptions(...$importOptions)))
            ->importPaths(...$paths);
    }
}
