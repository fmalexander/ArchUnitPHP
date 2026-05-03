<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\PHPUnit\Internal\CacheClassFileImporter;
use ArchUnitPhp\PHPUnit\Internal\CacheEntry;

/**
 * Process-global cache for imported `PhpClasses`. Same `(paths, importOptions)`
 * key returns the same instance across every test class in one `phpunit`
 * invocation; different keys reimport.
 *
 * Lifetime: one PHP process. There is no cross-invocation persistence.
 *
 * Cache key: sorted, canonical-form paths combined with sorted option
 * `canonicalKey()` strings. Two test classes that declare the same paths and
 * the same options (in any order) share the import. Path canonicalization
 * walks up to the longest existing prefix when `realpath()` fails on the full
 * path, so a directory that exists later in the suite (e.g., a code-generation
 * target) keys identically to its pre-creation form.
 *
 * Staleness: each entry snapshots file and directory mtimes at import time.
 * On hit, the snapshot is re-stat'd; if any tracked path's mtime has changed,
 * the entry is treated as a miss and the importer runs again. This is the
 * cross-`phpunit`-invocation safety net when the `Extension` is not wired.
 *
 * Tests can substitute `CacheClassFileImporter` via `setImporter()` (long-
 * scope; pair with `ClassCache::reset()` in `tearDown`) or `withImporter()`
 * (scoped; restores on return or exception).
 */
final class ClassCache
{
    private static ?self $instance = null;

    private CacheClassFileImporter $importer;

    /** @var array<string, CacheEntry> */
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
     * Long-scope test-substitute for the underlying importer (e.g., set in
     * `setUp`). Callers MUST pair this with `ClassCache::reset()` in
     * `tearDown` to avoid leaking the substitute into subsequent test
     * classes within the same `phpunit` invocation. For short-scope
     * substitution within a single test, prefer `withImporter()`.
     */
    public function setImporter(CacheClassFileImporter $importer): void
    {
        $this->importer = $importer;
    }

    /**
     * Run `$fn` with `$importer` substituted in, restoring the previous
     * importer on return — including on exception. Use for in-test
     * substitution where the substitute should not leak past the callable's
     * scope.
     *
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function withImporter(CacheClassFileImporter $importer, callable $fn): mixed
    {
        $previous = $this->importer;
        $this->importer = $importer;
        try {
            return $fn();
        } finally {
            $this->importer = $previous;
        }
    }

    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $importOptions
     */
    public function getClasses(array $paths, array $importOptions = []): PhpClasses
    {
        $key = self::buildKey($paths, $importOptions);
        $entry = $this->classes[$key] ?? null;
        if ($entry !== null && !$entry->isStale()) {
            return $entry->classes;
        }
        $classes = $this->importer->importClasses($paths, $importOptions);
        $this->classes[$key] = new CacheEntry(
            $classes,
            self::snapshotFileMtimes($classes),
            self::snapshotDirMtimes($paths),
        );
        return $classes;
    }

    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $options
     */
    private static function buildKey(array $paths, array $options): string
    {
        $resolvedPaths = [];
        foreach ($paths as $path) {
            $resolvedPaths[] = self::canonicalizePath($path);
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
     * Resolve `$path` to a canonical absolute form that is stable across
     * the creation/destruction of the path itself: when `realpath()` fails
     * on the full path, walk up to the longest existing ancestor and
     * append the unresolvable tail. This ensures a directory's pre-creation
     * key matches its post-creation key (when no symlinks are involved on
     * the resolved prefix).
     */
    private static function canonicalizePath(string $path): string
    {
        $real = realpath($path);
        if ($real !== false) {
            return $real;
        }
        $normalized = str_replace('\\', '/', $path);
        if ($normalized === '') {
            return '';
        }
        $segments = explode('/', $normalized);
        $tail = [];
        while ($segments !== [] && $segments !== ['']) {
            $candidate = implode('/', $segments);
            $real = realpath($candidate);
            if ($real !== false) {
                return $tail === []
                    ? $real
                    : $real . '/' . implode('/', array_reverse($tail));
            }
            $tail[] = array_pop($segments);
        }
        return rtrim($normalized, '/');
    }

    /**
     * @return array<string, int>
     */
    private static function snapshotFileMtimes(PhpClasses $classes): array
    {
        $mtimes = [];
        foreach ($classes as $class) {
            $path = $class->getSourceCodeLocation()->filePath;
            if ($path === '' || isset($mtimes[$path])) {
                continue;
            }
            $mtime = CacheEntry::statMtime($path);
            if ($mtime !== 0) {
                $mtimes[$path] = $mtime;
            }
        }
        return $mtimes;
    }

    /**
     * Snapshot mtimes of every configured path, including paths that don't
     * yet exist (recorded as `0`). The `0` sentinel ensures a directory
     * created later in the suite — e.g., a build-time codegen target — is
     * detected as a state change and triggers a reimport.
     *
     * @param list<string> $paths
     * @return array<string, int>
     */
    private static function snapshotDirMtimes(array $paths): array
    {
        $mtimes = [];
        foreach ($paths as $path) {
            $canonical = self::canonicalizePath($path);
            if (isset($mtimes[$canonical])) {
                continue;
            }
            $mtimes[$canonical] = CacheEntry::statMtime($canonical);
        }
        return $mtimes;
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
