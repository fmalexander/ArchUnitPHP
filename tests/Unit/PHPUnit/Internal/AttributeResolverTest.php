<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\PHPUnit\Internal;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludePath;
use ArchUnitPhp\Core\Importer\Internal\OptionKeyByClass;
use ArchUnitPhp\Core\Importer\Location;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\Internal\AttributeResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AttributeResolver::class)]
final class AttributeResolverTest extends TestCase
{
    public function test_resolves_analyze_classes_from_leaf(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(LeafWithOptions::class);
        self::assertSame(['src/'], $config->paths);
    }

    public function test_resolves_options_from_leaf(): void
    {
        $options = AttributeResolver::resolveImportOptions(LeafWithOptions::class);
        self::assertCount(2, $options);
        self::assertInstanceOf(DoNotIncludeTests::class, $options[0]);
        self::assertInstanceOf(DoNotIncludeVendor::class, $options[1]);
    }

    public function test_inherits_analyze_classes_from_parent(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(ChildWithoutOwnAttributes::class);
        self::assertSame(['src/'], $config->paths);
    }

    public function test_inherits_options_from_parent(): void
    {
        $options = AttributeResolver::resolveImportOptions(ChildWithoutOwnAttributes::class);
        self::assertCount(1, $options);
        self::assertInstanceOf(DoNotIncludeTests::class, $options[0]);
    }

    public function test_child_paths_override_parent_paths(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(ChildOverridesPaths::class);
        self::assertSame(['lib/'], $config->paths);
    }

    public function test_empty_child_paths_fall_through_to_parent(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(ChildWithEmptyAnalyzeClasses::class);
        self::assertSame(['src/'], $config->paths);
    }

    public function test_options_augment_across_chain(): void
    {
        $options = AttributeResolver::resolveImportOptions(ChildAugmentsOptions::class);
        $classes = array_map(static fn (ImportOption $o): string => $o::class, $options);
        // Child's options come first (child-first walk), then parent's.
        self::assertContains(OnlyIncludePath::class, $classes);
        self::assertContains(DoNotIncludeTests::class, $classes);
        self::assertCount(2, $options);
    }

    public function test_duplicate_options_dedup_by_canonical_key(): void
    {
        $options = AttributeResolver::resolveImportOptions(ChildRedeclaresParentOption::class);
        // Child re-declares #[DoNotIncludeTests]; parent has it too. Collapses to one.
        self::assertCount(1, $options);
        self::assertInstanceOf(DoNotIncludeTests::class, $options[0]);
    }

    public function test_missing_analyze_classes_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote(LeafWithoutAnalyzeClasses::class, '/') . '/');
        AttributeResolver::resolveAnalyzeClasses(LeafWithoutAnalyzeClasses::class);
    }

    public function test_multiple_analyze_classes_on_one_class_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/declares more than one #\[AnalyzeClasses\]/');
        AttributeResolver::resolveAnalyzeClasses(LeafWithDuplicateAnalyzeClasses::class);
    }

    public function test_finds_user_defined_import_option_subclass(): void
    {
        $options = AttributeResolver::resolveImportOptions(LeafWithCustomOption::class);
        self::assertCount(1, $options);
        self::assertInstanceOf(CustomImportOption::class, $options[0]);
    }

    public function test_walks_deep_chain(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(GrandchildOfChainRoot::class);
        self::assertSame(['src/'], $config->paths);

        $options = AttributeResolver::resolveImportOptions(GrandchildOfChainRoot::class);
        $classes = array_map(static fn (ImportOption $o): string => $o::class, $options);
        self::assertContains(OnlyIncludePath::class, $classes);
        self::assertContains(DoNotIncludeVendor::class, $classes);
        self::assertContains(DoNotIncludeTests::class, $classes);
    }

    public function test_returns_empty_options_when_no_options_in_chain(): void
    {
        $options = AttributeResolver::resolveImportOptions(LeafWithPathsOnly::class);
        self::assertSame([], $options);
    }
}

#[AnalyzeClasses(paths: ['src/'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
final class LeafWithOptions
{
}

#[AnalyzeClasses(paths: ['src/'])]
#[DoNotIncludeTests]
abstract class ParentBase
{
}

final class ChildWithoutOwnAttributes extends ParentBase
{
}

#[AnalyzeClasses(paths: ['lib/'])]
final class ChildOverridesPaths extends ParentBase
{
}

#[AnalyzeClasses(paths: [])]
final class ChildWithEmptyAnalyzeClasses extends ParentBase
{
}

#[OnlyIncludePath('#^Domain/#')]
final class ChildAugmentsOptions extends ParentBase
{
}

#[DoNotIncludeTests]
final class ChildRedeclaresParentOption extends ParentBase
{
}

final class LeafWithoutAnalyzeClasses
{
}

// Intentionally illegal: AnalyzeClasses is not IS_REPEATABLE. The duplicate
// declaration drives `test_multiple_analyze_classes_on_one_class_throws`,
// which asserts the resolver fails fast with a clear message before
// `newInstance()` is reached. Psalm suppression in psalm.xml.
#[AnalyzeClasses(paths: ['src/'])]
/** @phpstan-ignore attribute.nonRepeatable */
#[AnalyzeClasses(paths: ['lib/'])]
final class LeafWithDuplicateAnalyzeClasses
{
}

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class CustomImportOption implements ImportOption
{
    use OptionKeyByClass;

    #[\Override]
    public function apply(Location $location): bool
    {
        return true;
    }
}

#[AnalyzeClasses(paths: ['src/'])]
#[CustomImportOption]
final class LeafWithCustomOption
{
}

#[AnalyzeClasses(paths: ['src/'])]
#[DoNotIncludeTests]
abstract class ChainRoot
{
}

#[DoNotIncludeVendor]
abstract class ChainMiddle extends ChainRoot
{
}

#[OnlyIncludePath('#^Domain/#')]
final class GrandchildOfChainRoot extends ChainMiddle
{
}

#[AnalyzeClasses(paths: ['src/'])]
final class LeafWithPathsOnly
{
}
