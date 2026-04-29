<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer;

use ArchUnitPhp\Base\ArchUnitException;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Importer\ImportOption\FromComposerAutoload;
use ArchUnitPhp\Core\Importer\Internal\ClassFileParser;
use ArchUnitPhp\Core\Importer\Internal\ClassGraphCreator;
use ArchUnitPhp\Core\Importer\Internal\ClassLikeConverter;
use ArchUnitPhp\Core\Importer\Internal\ReflectionAdapter;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Roave\BetterReflection\Reflection\ReflectionClass;

/**
 * Public entry point. Discovers `.php` files under the given paths, applies
 * `ImportOption` filters, and produces a `PhpClasses` collection of typed
 * domain objects.
 *
 * Phase A first pass: structural model only — methods/properties/constants/
 * enum-cases/types/attributes/inheritance edges. Access edges (`getAccessesFromSelf`
 * etc.) are wired in Session 3 by `ClassGraphCreator`; until then they return `[]`.
 */
final class ClassFileImporter
{
    private readonly ImportOptions $options;

    private readonly LoggerInterface $logger;

    public function __construct(?ImportOptions $options = null, ?LoggerInterface $logger = null)
    {
        $this->options = $options ?? new ImportOptions();
        $this->logger = $logger ?? new NullLogger();
    }

    public function withImportOption(ImportOption $option): self
    {
        return new self($this->options->with($option), $this->logger);
    }

    public function withImportOptions(ImportOption ...$options): self
    {
        $merged = $this->options;
        foreach ($options as $option) {
            $merged = $merged->with($option);
        }
        return new self($merged, $this->logger);
    }

    /**
     * Attach a PSR-3 logger. Diagnostics (parse failures, unreadable files,
     * malformed docblocks) flow to this logger as `debug` / `warning` records.
     * Default: `NullLogger` — diagnostics are silently dropped.
     */
    public function withLogger(LoggerInterface $logger): self
    {
        return new self($this->options, $logger);
    }

    public function importPath(string $path): PhpClasses
    {
        return $this->importPaths($path);
    }

    public function importPaths(string ...$paths): PhpClasses
    {
        $locations = Locations::ofPaths(...$paths);
        $kept = array_values(array_filter(
            $locations,
            fn (Location $loc): bool => $this->options->shouldImport($loc),
        ));

        return $this->importLocations($kept);
    }

    public function importComposerProject(string $composerJsonPath, bool $includeDev = false): PhpClasses
    {
        $option = new FromComposerAutoload($composerJsonPath, $includeDev);
        $importer = $this->withImportOption($option);
        return $importer->importPaths(...$option->getDirectories());
    }

    /**
     * @param list<Location> $locations
     */
    private function importLocations(array $locations): PhpClasses
    {
        if ($locations === []) {
            return new PhpClasses([]);
        }

        $adapter = new ReflectionAdapter($locations);
        $reflections = $adapter->reflectImportedClasses();

        // Index by FQCN.
        /** @var array<string, ReflectionClass> $byFqcn */
        $byFqcn = [];
        foreach ($reflections as $reflection) {
            $fqcn = ltrim($reflection->getName(), '\\');
            $byFqcn[$fqcn] = $reflection;
        }

        // Topological order: parents/interfaces/used-traits before dependents.
        $order = self::topologicalSort($byFqcn);

        $built = []; // FQCN → PhpClassLike
        foreach ($order as $fqcn) {
            $reflection = $byFqcn[$fqcn];

            $superclass = null;
            $parentName = $reflection->getParentClassName();
            if ($parentName !== null && isset($built[ltrim($parentName, '\\')])) {
                $resolved = $built[ltrim($parentName, '\\')];
                if ($resolved instanceof PhpClass) {
                    $superclass = $resolved;
                }
            }

            $interfaces = [];
            foreach (array_keys($reflection->getImmediateInterfaces()) as $name) {
                $key = ltrim($name, '\\');
                if (isset($built[$key]) && $built[$key] instanceof PhpInterface) {
                    $interfaces[] = $built[$key];
                }
            }

            $traits = [];
            foreach ($reflection->getTraitNames() as $traitName) {
                $key = ltrim($traitName, '\\');
                if (isset($built[$key]) && $built[$key] instanceof PhpTrait) {
                    $traits[] = $built[$key];
                }
            }

            $built[$fqcn] = ClassLikeConverter::build($reflection, $superclass, $interfaces, $traits);
        }

        $this->bindRawAccessRecords($locations, $built);

        (new ClassGraphCreator($built))->createGraph();

        $classes = new PhpClasses(array_values($built));
        foreach ($built as $classLike) {
            $classLike->_bindRegistry($classes);
        }
        return $classes;
    }

    /**
     * Second pass: parse each location with nikic/php-parser, run
     * `ReferenceExtractingVisitor`, and bind the raw access records onto each
     * `PhpClassLike`.  Files that produce records for FQCNs not in the imported
     * set (e.g., because the class was filtered out) are silently dropped.
     *
     * Phase A Sessions 1–2: records are stored but not yet translated into
     * typed `PhpAccess` instances. Session 3's `ClassGraphCreator` consumes
     * `_getRawAccessRecords()` and populates the access edges.
     *
     * @param list<Location> $locations
     * @param array<string, PhpClassLike> $built
     */
    private function bindRawAccessRecords(array $locations, array $built): void
    {
        $parser = new ClassFileParser($this->logger);
        $ignoresDocblockTypes = $this->options->ignoresDocblockTypes();

        /** @var array<string, list<\ArchUnitPhp\Core\Importer\Internal\Raw\RawAccessRecord>> $byFqcn */
        $byFqcn = [];
        foreach ($locations as $location) {
            if ($location->absolutePath === '') {
                continue;
            }
            foreach ($parser->parse($location->absolutePath, $ignoresDocblockTypes) as $rawClassFile) {
                $fqcn = ltrim($rawClassFile->classFqcn, '\\');
                if (!isset($built[$fqcn])) {
                    // Records for FQCNs not in the imported set are dropped.
                    // This includes synthesized `class@anonymous\…` FQCNs —
                    // better-reflection's filesystem walk doesn't enumerate
                    // anonymous classes, so they never make it into `$built`.
                    // Phase B will introduce an importer extension that adds
                    // them; until then anonymous-class accesses are invisible
                    // by design (see CLAUDE.md, Phase A Session 3 deferrals).
                    continue;
                }
                $byFqcn[$fqcn] = array_merge($byFqcn[$fqcn] ?? [], $rawClassFile->accessRecords);
            }
        }

        foreach ($built as $fqcn => $classLike) {
            $classLike->_bindRawAccessRecords($byFqcn[$fqcn] ?? []);
        }
    }

    /**
     * Topologically order FQCNs so that for any class C, its parent / extended
     * interfaces / used traits appear before C. Externals (not in `$byFqcn`)
     * are skipped — only the in-scope dependency edges constrain ordering.
     *
     * @param array<string, ReflectionClass> $byFqcn
     * @return list<string>
     */
    private static function topologicalSort(array $byFqcn): array
    {
        $visited = [];
        $temp = [];
        $order = [];

        $visit = function (string $fqcn) use (&$visit, &$visited, &$temp, &$order, $byFqcn): void {
            if (isset($visited[$fqcn])) {
                return;
            }
            if (isset($temp[$fqcn])) {
                throw new ArchUnitException(sprintf('Cyclic class hierarchy involving %s', $fqcn));
            }
            $temp[$fqcn] = true;
            $reflection = $byFqcn[$fqcn] ?? null;
            if ($reflection !== null) {
                $deps = [];
                $parent = $reflection->getParentClassName();
                if ($parent !== null) {
                    $deps[] = ltrim($parent, '\\');
                }
                foreach (array_keys($reflection->getImmediateInterfaces()) as $name) {
                    $deps[] = ltrim($name, '\\');
                }
                foreach ($reflection->getTraitNames() as $traitName) {
                    $deps[] = ltrim($traitName, '\\');
                }
                foreach ($deps as $dep) {
                    if (isset($byFqcn[$dep])) {
                        $visit($dep);
                    }
                }
            }
            unset($temp[$fqcn]);
            $visited[$fqcn] = true;
            $order[] = $fqcn;
        };

        foreach (array_keys($byFqcn) as $fqcn) {
            $visit($fqcn);
        }
        return $order;
    }
}
