<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Core\Importer\ImportOption\ExcludeMatchingPath;
use ArchUnitPhp\Core\Importer\ImportOption\FromComposerAutoload;
use ArchUnitPhp\Core\Importer\ImportOption\IgnoreDocblockTypes;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludePath;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludeTests;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Confirms each built-in `ImportOption` is usable as a class-level PHP
 * `#[Attribute]`. Phase C's `AttributeResolver` walks test classes and matches
 * any attribute whose class implements `ImportOption` via
 * `\ReflectionAttribute::IS_INSTANCEOF` — the back-port decoration is what
 * makes that work.
 */
#[CoversClass(DoNotIncludeTests::class)]
#[CoversClass(DoNotIncludeVendor::class)]
#[CoversClass(IgnoreDocblockTypes::class)]
#[CoversClass(OnlyIncludePath::class)]
#[CoversClass(OnlyIncludeTests::class)]
#[CoversClass(ExcludeMatchingPath::class)]
#[CoversClass(FromComposerAutoload::class)]
final class AttributeDecorationTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<ImportOption>}>
     */
    public static function provideOptionClasses(): iterable
    {
        yield 'DoNotIncludeTests' => [DoNotIncludeTests::class];
        yield 'DoNotIncludeVendor' => [DoNotIncludeVendor::class];
        yield 'IgnoreDocblockTypes' => [IgnoreDocblockTypes::class];
        yield 'OnlyIncludePath' => [OnlyIncludePath::class];
        yield 'OnlyIncludeTests' => [OnlyIncludeTests::class];
        yield 'ExcludeMatchingPath' => [ExcludeMatchingPath::class];
        yield 'FromComposerAutoload' => [FromComposerAutoload::class];
    }

    /**
     * @param class-string<ImportOption> $optionClass
     */
    #[DataProvider('provideOptionClasses')]
    public function test_option_class_is_decorated_with_attribute(string $optionClass): void
    {
        $reflection = new \ReflectionClass($optionClass);
        $attrs = $reflection->getAttributes(\Attribute::class);
        self::assertCount(1, $attrs, sprintf('%s must declare exactly one #[Attribute(...)]', $optionClass));
    }

    /**
     * @param class-string<ImportOption> $optionClass
     */
    #[DataProvider('provideOptionClasses')]
    public function test_option_attribute_targets_class_and_is_repeatable(string $optionClass): void
    {
        $reflection = new \ReflectionClass($optionClass);
        $attr = $reflection->getAttributes(\Attribute::class)[0];
        $instance = $attr->newInstance();
        self::assertInstanceOf(\Attribute::class, $instance);

        $expected = \Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE;
        self::assertSame(
            $expected,
            $instance->flags,
            sprintf('%s should be TARGET_CLASS | IS_REPEATABLE', $optionClass),
        );
    }

    public function test_option_can_be_used_as_attribute_on_a_test_class(): void
    {
        $reflection = new \ReflectionClass(FixtureClassWithImportOptions::class);
        $attrs = $reflection->getAttributes(
            ImportOption::class,
            \ReflectionAttribute::IS_INSTANCEOF,
        );
        self::assertCount(3, $attrs);

        $instances = array_map(static fn ($a): ImportOption => $a->newInstance(), $attrs);
        self::assertInstanceOf(DoNotIncludeTests::class, $instances[0]);
        self::assertInstanceOf(DoNotIncludeVendor::class, $instances[1]);
        self::assertInstanceOf(OnlyIncludePath::class, $instances[2]);
    }

    public function test_repeatable_options_can_appear_more_than_once(): void
    {
        $reflection = new \ReflectionClass(FixtureClassWithRepeatedOption::class);
        $attrs = $reflection->getAttributes(
            ImportOption::class,
            \ReflectionAttribute::IS_INSTANCEOF,
        );
        self::assertCount(2, $attrs);
    }
}

#[DoNotIncludeTests]
#[DoNotIncludeVendor]
#[OnlyIncludePath('#^src/Domain/#')]
final class FixtureClassWithImportOptions
{
}

#[OnlyIncludePath('#^src/Domain/#')]
#[OnlyIncludePath('#^src/Application/#')]
final class FixtureClassWithRepeatedOption
{
}
