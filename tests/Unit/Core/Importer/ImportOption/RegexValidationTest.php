<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption\ExcludeMatchingPath;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludePath;
use ArchUnitPhp\Core\Importer\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExcludeMatchingPath::class)]
#[CoversClass(OnlyIncludePath::class)]
final class RegexValidationTest extends TestCase
{
    public function test_exclude_matching_path_rejects_invalid_regex(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/ExcludeMatchingPath pattern is invalid/');
        new ExcludeMatchingPath('#(unclosed');
    }

    public function test_exclude_matching_path_rejects_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ExcludeMatchingPath('');
    }

    public function test_only_include_path_rejects_invalid_regex(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/OnlyIncludePath pattern is invalid/');
        new OnlyIncludePath('#valid#', '#(unclosed');
    }

    public function test_only_include_path_rejects_empty_pattern(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OnlyIncludePath('#valid#', '');
    }

    public function test_only_include_path_requires_at_least_one_pattern(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new OnlyIncludePath();
    }

    public function test_valid_patterns_work_at_apply_time(): void
    {
        $loc = new Location('/abs/src/Foo.php', 'src/Foo.php');

        self::assertFalse((new ExcludeMatchingPath('#^src/#'))->apply($loc));
        self::assertTrue((new ExcludeMatchingPath('#^other/#'))->apply($loc));

        self::assertTrue((new OnlyIncludePath('#^src/#'))->apply($loc));
        self::assertFalse((new OnlyIncludePath('#^other/#'))->apply($loc));
    }
}
