<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit\Internal;

use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * One slot in `ClassCache`'s map: the imported `PhpClasses` plus the file-
 * and directory-mtime snapshots taken at import time. `isStale()` re-stats
 * the snapshot and reports whether any tracked path's mtime has changed —
 * the cross-`phpunit`-invocation safety net for source-file edits when the
 * `Extension` is not wired (or when both invocations live in the same PHP
 * process, e.g., `phpunit-watcher` / IDE re-runs).
 *
 * Snapshot scope:
 * - `fileMtimes`: every distinct source path that contributed a class to
 *   the imported `PhpClasses`. Catches content edits to existing files.
 * - `dirMtimes`: the configured top-level paths the user passed to
 *   `getClasses()`. Catches additions and deletions inside those directories
 *   (a directory's mtime updates when its entry list changes).
 *
 * Cost on cache hit: O(files imported) `stat` calls. Acceptable for typical
 * project sizes; revisit if profiling motivates per-invocation memoization.
 *
 * @internal
 */
final readonly class CacheEntry
{
    /**
     * @param array<string, int> $fileMtimes Map of file path → mtime at import time.
     * @param array<string, int> $dirMtimes  Map of directory path → mtime at import time.
     */
    public function __construct(
        public PhpClasses $classes,
        public array $fileMtimes,
        public array $dirMtimes,
    ) {
    }

    public function isStale(): bool
    {
        foreach ($this->fileMtimes as $file => $captured) {
            $now = self::statMtime($file);
            if ($now !== $captured) {
                return true;
            }
        }
        foreach ($this->dirMtimes as $dir => $captured) {
            $now = self::statMtime($dir);
            if ($now !== $captured) {
                return true;
            }
        }
        return false;
    }

    /**
     * Read the mtime of a path. Returns `0` for non-existent paths — the
     * sentinel that lets a configured path which did not exist at import
     * time correctly trigger staleness once it appears.
     */
    public static function statMtime(string $path): int
    {
        if (!is_file($path) && !is_dir($path)) {
            return 0;
        }
        $mtime = @filemtime($path);
        return $mtime === false ? 0 : $mtime;
    }
}
