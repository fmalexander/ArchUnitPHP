<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SourceCodeLocation::class)]
final class SourceCodeLocationTest extends TestCase
{
    public function test_stores_file_path_and_line_number(): void
    {
        $location = new SourceCodeLocation('/abs/path/Foo.php', 42);

        self::assertSame('/abs/path/Foo.php', $location->getFilePath());
        self::assertSame(42, $location->getLineNumber());
    }

    public function test_default_line_number_is_class_level_zero(): void
    {
        $location = new SourceCodeLocation('/abs/path/Foo.php');

        self::assertSame(0, $location->getLineNumber());
    }

    public function test_string_form_is_clickable_in_ides(): void
    {
        self::assertSame('(/abs/path/Foo.php:42)', (string) new SourceCodeLocation('/abs/path/Foo.php', 42));
        self::assertSame('(/abs/path/Foo.php:0)', (string) new SourceCodeLocation('/abs/path/Foo.php'));
    }

    public function test_negative_line_number_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Line number must be non-negative, got -1');

        new SourceCodeLocation('/abs/path/Foo.php', -1);
    }

    public function test_with_line_number_returns_new_instance(): void
    {
        $original = new SourceCodeLocation('/abs/path/Foo.php', 1);
        $updated = $original->withLineNumber(99);

        self::assertSame(1, $original->getLineNumber());
        self::assertSame(99, $updated->getLineNumber());
        self::assertSame($original->getFilePath(), $updated->getFilePath());
    }

    public function test_value_equality(): void
    {
        $a = new SourceCodeLocation('/abs/path/Foo.php', 42);
        $b = new SourceCodeLocation('/abs/path/Foo.php', 42);
        $c = new SourceCodeLocation('/abs/path/Foo.php', 43);

        self::assertEquals($a, $b);
        self::assertNotEquals($a, $c);
    }
}
