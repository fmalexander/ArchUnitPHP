<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludePath;
use ArchUnitPhp\PHPUnit\ClassCache;
use ArchUnitPhp\PHPUnit\Internal\CacheClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassCache::class)]
#[CoversClass(CacheClassFileImporter::class)]
final class ClassCacheTest extends TestCase
{
    private ?CountingImporter $importer = null;

    private string $tmpDir = '';

    #[\Override]
    protected function setUp(): void
    {
        ClassCache::reset();
        $this->importer = new CountingImporter();
        ClassCache::shared()->setImporter($this->importer);

        $this->tmpDir = sys_get_temp_dir() . '/' . uniqid('archunitphp-cache-test-', true);
        @mkdir($this->tmpDir . '/src', 0o777, true);
        @mkdir($this->tmpDir . '/lib', 0o777, true);
    }

    #[\Override]
    protected function tearDown(): void
    {
        ClassCache::reset();
        @rmdir($this->tmpDir . '/src');
        @rmdir($this->tmpDir . '/lib');
        @rmdir($this->tmpDir);
    }

    private function importer(): CountingImporter
    {
        self::assertNotNull($this->importer);
        return $this->importer;
    }

    public function test_same_paths_and_options_return_same_instance(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src'], [new DoNotIncludeTests()]);
        $b = $cache->getClasses([$this->tmpDir . '/src'], [new DoNotIncludeTests()]);
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_distinct_paths_get_distinct_instances(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src']);
        $b = $cache->getClasses([$this->tmpDir . '/lib']);
        self::assertNotSame($a, $b);
        self::assertSame(2, $this->importer()->count);
    }

    public function test_distinct_options_get_distinct_instances(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src'], [new DoNotIncludeTests()]);
        $b = $cache->getClasses([$this->tmpDir . '/src'], [new DoNotIncludeVendor()]);
        self::assertNotSame($a, $b);
        self::assertSame(2, $this->importer()->count);
    }

    public function test_path_order_does_not_matter(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src', $this->tmpDir . '/lib']);
        $b = $cache->getClasses([$this->tmpDir . '/lib', $this->tmpDir . '/src']);
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_option_order_does_not_matter(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses(
            [$this->tmpDir . '/src'],
            [new DoNotIncludeTests(), new DoNotIncludeVendor()],
        );
        $b = $cache->getClasses(
            [$this->tmpDir . '/src'],
            [new DoNotIncludeVendor(), new DoNotIncludeTests()],
        );
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_only_include_path_with_same_pattern_shares_cache(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src'], [new OnlyIncludePath('#^Domain/#')]);
        $b = $cache->getClasses([$this->tmpDir . '/src'], [new OnlyIncludePath('#^Domain/#')]);
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_only_include_path_with_different_pattern_imports_separately(): void
    {
        $cache = ClassCache::shared();
        $cache->getClasses([$this->tmpDir . '/src'], [new OnlyIncludePath('#^Domain/#')]);
        $cache->getClasses([$this->tmpDir . '/src'], [new OnlyIncludePath('#^Application/#')]);
        self::assertSame(2, $this->importer()->count);
    }

    public function test_paths_normalized_to_realpath(): void
    {
        $cache = ClassCache::shared();
        $a = $cache->getClasses([$this->tmpDir . '/src']);
        $b = $cache->getClasses([$this->tmpDir . '/src/.']);
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_paths_that_share_a_realpath_prefix_do_not_collide(): void
    {
        // Defense-in-depth for the cache key encoding: paths that, when
        // joined naively, could produce identical concatenations (e.g.
        // "/a/b" + sep + "/c" vs "/a" + sep + "/b/c") must remain distinct.
        // Length-prefix encoding makes this safe; a literal-control-byte
        // collision is blocked upstream by realpath()'s null-byte check.
        @mkdir($this->tmpDir . '/a/b/c', 0o777, true);
        @mkdir($this->tmpDir . '/a/b-c', 0o777, true);
        try {
            $cache = ClassCache::shared();
            $cache->getClasses([$this->tmpDir . '/a/b', $this->tmpDir . '/c']);
            $cache->getClasses([$this->tmpDir . '/a', $this->tmpDir . '/b-c']);
            self::assertSame(2, $this->importer()->count);
        } finally {
            @rmdir($this->tmpDir . '/a/b/c');
            @rmdir($this->tmpDir . '/a/b');
            @rmdir($this->tmpDir . '/a/b-c');
            @rmdir($this->tmpDir . '/a');
        }
    }

    public function test_reset_clears_cache(): void
    {
        ClassCache::shared()->getClasses([$this->tmpDir . '/src']);
        ClassCache::reset();

        $newImporter = new CountingImporter();
        ClassCache::shared()->setImporter($newImporter);
        ClassCache::shared()->getClasses([$this->tmpDir . '/src']);

        self::assertSame(1, $newImporter->count);
    }

    public function test_lazy_import_is_not_called_until_get(): void
    {
        ClassCache::shared();
        self::assertSame(0, $this->importer()->count);
    }

    public function test_double_call_only_imports_once(): void
    {
        $cache = ClassCache::shared();
        $cache->getClasses([$this->tmpDir . '/src']);
        $cache->getClasses([$this->tmpDir . '/src']);
        $cache->getClasses([$this->tmpDir . '/src']);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_empty_paths_return_empty_phpclasses_via_importer(): void
    {
        $cache = ClassCache::shared();
        $classes = $cache->getClasses([]);
        self::assertCount(0, $classes->asList());
        // Empty path lists short-circuit to empty PhpClasses without invoking
        // ClassFileImporter — no real-world need for the importer to deal
        // with empty input, and it lets us avoid an empty-locations branch
        // there. Cached the same way as any other key.
        self::assertSame(1, $this->importer()->count);
    }
}

final class CountingImporter extends CacheClassFileImporter
{
    public int $count = 0;

    /**
     * @param list<string>       $paths
     * @param list<ImportOption> $importOptions
     */
    #[\Override]
    public function importClasses(array $paths, array $importOptions): PhpClasses
    {
        $this->count++;
        return new PhpClasses([]);
    }
}
