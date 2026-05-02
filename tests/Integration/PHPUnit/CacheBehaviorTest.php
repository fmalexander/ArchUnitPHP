<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\PHPUnit\ClassCache;
use ArchUnitPhp\PHPUnit\Internal\CacheClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassCache::class)]
#[CoversClass(CacheClassFileImporter::class)]
final class CacheBehaviorTest extends TestCase
{
    private ?CountingImporter $importer = null;

    private string $analyzedDir = '';

    #[\Override]
    protected function setUp(): void
    {
        ClassCache::reset();
        $this->importer = new CountingImporter();
        ClassCache::shared()->setImporter($this->importer);
        $real = realpath(__DIR__ . '/../../Fixtures/phpunit/analyzed');
        $this->analyzedDir = $real !== false ? $real : __DIR__ . '/../../Fixtures/phpunit/analyzed';
    }

    #[\Override]
    protected function tearDown(): void
    {
        ClassCache::reset();
    }

    private function importer(): CountingImporter
    {
        self::assertNotNull($this->importer);
        return $this->importer;
    }

    public function test_two_test_classes_with_same_paths_share_one_import(): void
    {
        $a = ClassCache::shared()->getClasses([$this->analyzedDir], [new DoNotIncludeTests()]);
        $b = ClassCache::shared()->getClasses([$this->analyzedDir], [new DoNotIncludeTests()]);
        self::assertSame($a, $b);
        self::assertSame(1, $this->importer()->count);
    }

    public function test_different_paths_import_separately(): void
    {
        ClassCache::shared()->getClasses([$this->analyzedDir]);
        ClassCache::shared()->getClasses([$this->analyzedDir . '/App/Domain']);
        self::assertSame(2, $this->importer()->count);
    }

    public function test_same_paths_with_different_options_import_separately(): void
    {
        ClassCache::shared()->getClasses([$this->analyzedDir], [new DoNotIncludeTests()]);
        ClassCache::shared()->getClasses([$this->analyzedDir], [new DoNotIncludeVendor()]);
        self::assertSame(2, $this->importer()->count);
    }

    public function test_reset_between_classes_re_imports(): void
    {
        ClassCache::shared()->getClasses([$this->analyzedDir]);
        ClassCache::reset();
        $newImporter = new CountingImporter();
        ClassCache::shared()->setImporter($newImporter);
        ClassCache::shared()->getClasses([$this->analyzedDir]);

        self::assertSame(1, $this->importer()->count);
        self::assertSame(1, $newImporter->count);
    }

    public function test_repeated_calls_in_same_class_share_import(): void
    {
        ClassCache::shared()->getClasses([$this->analyzedDir]);
        ClassCache::shared()->getClasses([$this->analyzedDir]);
        ClassCache::shared()->getClasses([$this->analyzedDir]);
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
