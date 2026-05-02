<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\PHPUnit;

use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AnalyzeClasses::class)]
final class AnalyzeClassesTest extends TestCase
{
    public function test_default_paths_is_empty(): void
    {
        $a = new AnalyzeClasses();
        self::assertSame([], $a->paths);
    }

    public function test_paths_are_stored_verbatim(): void
    {
        $a = new AnalyzeClasses(paths: ['src/', 'lib/']);
        self::assertSame(['src/', 'lib/'], $a->paths);
    }

    public function test_attribute_targets_class_only(): void
    {
        $reflection = new \ReflectionClass(AnalyzeClasses::class);
        $attr = $reflection->getAttributes(\Attribute::class)[0]->newInstance();
        self::assertSame(\Attribute::TARGET_CLASS, $attr->flags);
    }

    public function test_attribute_is_readonly(): void
    {
        $reflection = new \ReflectionClass(AnalyzeClasses::class);
        self::assertTrue($reflection->isReadOnly());
    }
}
