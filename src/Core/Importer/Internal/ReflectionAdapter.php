<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Core\Importer\Location;
use Roave\BetterReflection\BetterReflection;
use Roave\BetterReflection\Reflection\ReflectionClass;
use Roave\BetterReflection\Reflector\DefaultReflector;
use Roave\BetterReflection\SourceLocator\Type\AggregateSourceLocator;
use Roave\BetterReflection\SourceLocator\Type\MemoizingSourceLocator;
use Roave\BetterReflection\SourceLocator\Type\SingleFileSourceLocator;

/**
 * Wraps `roave/better-reflection`. The domain layer never sees better-reflection
 * symbols; this adapter is the single chokepoint.
 *
 * Phase A creates one adapter per import call. Each call gets a fresh source
 * locator scoped to the imported files, layered on top of better-reflection's
 * stub locator so built-in PHP classes (`\Throwable`, `\Stringable`, etc.) are
 * resolvable as parents/interfaces of the imported types — but only classes
 * declared in the imported files appear in `reflectImportedClasses()`.
 *
 * @internal
 */
final class ReflectionAdapter
{
    private readonly DefaultReflector $reflector;

    /** @var array<string, true> Absolute paths of imported files (keys for O(1) lookup) */
    private readonly array $importedFilePaths;

    /**
     * @param list<Location> $locations The files to import.
     */
    public function __construct(array $locations)
    {
        $bootstrap = new BetterReflection();
        $astLocator = $bootstrap->astLocator();

        $perFileLocators = [];
        $importedPaths = [];
        foreach ($locations as $location) {
            if ($location->absolutePath === '') {
                continue;
            }
            $perFileLocators[] = new SingleFileSourceLocator($location->absolutePath, $astLocator);
            $importedPaths[$location->absolutePath] = true;
        }
        $this->importedFilePaths = $importedPaths;

        // Built-in / autoloaded classes come from the bootstrap locator (used to resolve parents).
        $perFileLocators[] = $bootstrap->sourceLocator();

        $this->reflector = new DefaultReflector(
            new MemoizingSourceLocator(new AggregateSourceLocator($perFileLocators)),
        );
    }

    /**
     * @return list<ReflectionClass>
     */
    public function reflectImportedClasses(): array
    {
        $all = [];
        foreach ($this->reflector->reflectAllClasses() as $class) {
            $file = $class->getFileName();
            if ($file !== null && isset($this->importedFilePaths[$file])) {
                $all[] = $class;
            }
        }
        return $all;
    }

    /**
     * Resolve an arbitrary FQCN (e.g. a parent class outside the imported set)
     * via the layered source locator. Used when building class-likes that
     * reference external classes (`extends \Exception`).
     *
     * @return ReflectionClass|null `null` if the class cannot be located.
     */
    public function tryReflectClass(string $fqcn): ?ReflectionClass
    {
        try {
            return $this->reflector->reflectClass($fqcn);
        } catch (\Throwable) {
            return null;
        }
    }
}
