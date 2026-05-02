<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludeTests;
use ArchUnitPhp\Core\Importer\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(OnlyIncludeTests::class)]
final class OnlyIncludeTestsTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideLocations(): iterable
    {
        yield 'lowercase tests directory' => ['tests/Unit/FooTest.php', true];
        yield 'lowercase test directory' => ['test/FooTest.php', true];
        yield 'PascalCase Tests directory' => ['Tests/FooTest.php', true];
        yield 'PascalCase Test directory' => ['Test/FooTest.php', true];
        yield 'nested tests directory' => ['src/foo/tests/BarTest.php', true];
        yield 'Test.php suffix outside test dir' => ['lib/IntegrationTest.php', true];

        yield 'src file' => ['src/Foo.php', false];
        yield 'vendor file' => ['vendor/acme/lib/Foo.php', false];
        yield 'project root file' => ['index.php', false];
        yield 'Test in middle of name not at end' => ['src/TestRunner.php', false];
    }

    #[DataProvider('provideLocations')]
    public function test_apply_decides_inclusion_per_path(string $relativePath, bool $expected): void
    {
        $location = new Location('/abs/' . $relativePath, $relativePath);
        self::assertSame($expected, (new OnlyIncludeTests())->apply($location));
    }
}
