<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Core\Importer\ImportOption\FromComposerAutoload;
use ArchUnitPhp\Core\Importer\Internal\ComposerAutoloadResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FromComposerAutoload::class)]
#[CoversClass(ComposerAutoloadResolver::class)]
final class ClassFileImporterComposerAutoloadTest extends TestCase
{
    private const FIXTURE_DIR = __DIR__ . '/../Fixtures/importer/composerautoload';

    public function test_importComposerProject_resolves_psr4_paths(): void
    {
        $classes = (new ClassFileImporter())->importComposerProject(self::FIXTURE_DIR . '/composer.json');
        self::assertTrue($classes->contains('ArchUnitPhp\\Tests\\Fixtures\\importer\\composerautoload\\Src\\Hello'));
    }

    public function test_resolver_returns_directory_for_psr4_root(): void
    {
        $dirs = ComposerAutoloadResolver::resolveDirectories(self::FIXTURE_DIR . '/composer.json');
        self::assertNotEmpty($dirs);
        self::assertSame(realpath(self::FIXTURE_DIR . '/src'), realpath($dirs[0]));
    }
}
