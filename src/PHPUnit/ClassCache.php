<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\PHPUnit\Internal\CacheClassFileImporter;

/**
 * Process-global cache for imported `PhpClasses`. Same `(paths, importOptions)`
 * key returns the same instance across every test class in one `phpunit`
 * invocation; different keys reimport.
 *
 * Lifetime: one PHP process. There is no cross-invocation persistence.
 *
 * Cache key: sorted, `realpath()`-normalized paths combined with sorted option
 * `canonicalKey()` strings. Two test classes that declare the same paths and
 * the same options (in any order) share the import.
 *
 * Tests can substitute `CacheClassFileImporter` via `setImporter()` to count
 * import invocations without parsing real source.
 */
final class ClassCache
{
    private static ?self $instance = null;

    private CacheClassFileImporter $importer;

    /** @var array<string, PhpClasses> */
    private array $classes = [];

    private function __construct()
    {
        $this->importer = new CacheClassFileImporter();
    }

    public static function shared(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Drop the cached singleton (and its imported classes). Subsequent
     * `shared()` returns a fresh instance.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    /**
     * Substitute the underlying importer (test seam). Calling this on a fresh
     * cache (no entries yet) is the supported usage; replacing mid-flight
     * leaves existing cached entries intact.
     */
    public function setImporter(CacheClassFileImporter $importer): void
    {
        $this->importer = $importer;
    }

    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $importOptions
     */
    public function getClasses(array $paths, array $importOptions = []): PhpClasses
    {
        $key = self::buildKey($paths, $importOptions);
        return $this->classes[$key] ??= $this->importer->importClasses($paths, $importOptions);
    }

    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $options
     */
    private static function buildKey(array $paths, array $options): string
    {
        $resolvedPaths = [];
        foreach ($paths as $path) {
            $real = realpath($path);
            $resolvedPaths[] = $real !== false ? $real : $path;
        }
        sort($resolvedPaths);

        $optionKeys = array_map(static fn (ImportOption $o): string => $o->canonicalKey(), $options);
        sort($optionKeys);

        // Each entry is length-prefixed so that lists like
        // ["/a", "b"] and ["/a\0b"] cannot collide under naive
        // `implode(separator, ...)`. Format: "<bytelen>:<bytes>".
        return self::encodeList($resolvedPaths) . "\x1F" . self::encodeList($optionKeys);
    }

    /**
     * @param list<string> $items
     */
    private static function encodeList(array $items): string
    {
        $parts = array_map(static fn (string $item): string => strlen($item) . ':' . $item, $items);
        return implode('|', $parts);
    }
}
