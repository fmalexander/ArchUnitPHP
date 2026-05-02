<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\PHPUnit;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;
use ArchUnitPhp\PHPUnit\ClassCache;
use ArchUnitPhp\PHPUnit\Internal\AttributeResolver;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AttributeResolver::class)]
#[CoversClass(ArchTestCase::class)]
final class InheritanceTest extends TestCase
{
    #[\Override]
    protected function setUp(): void
    {
        ClassCache::reset();
    }

    #[\Override]
    protected function tearDown(): void
    {
        ClassCache::reset();
    }

    public function test_leaf_inherits_paths_and_options_from_abstract_base(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(LeafInheritsAll::class);
        self::assertSame(['src/'], $config->paths);

        $options = AttributeResolver::resolveImportOptions(LeafInheritsAll::class);
        $classes = array_map(static fn ($o): string => $o::class, $options);
        self::assertContains(DoNotIncludeTests::class, $classes);
        self::assertContains(DoNotIncludeVendor::class, $classes);
    }

    public function test_leaf_overrides_parent_paths(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(LeafOverridesPaths::class);
        self::assertSame(['custom/'], $config->paths);
    }

    public function test_leaf_inherits_options_when_overriding_only_paths(): void
    {
        $options = AttributeResolver::resolveImportOptions(LeafOverridesPaths::class);
        $classes = array_map(static fn ($o): string => $o::class, $options);
        // Parent's options remain even when leaf overrides paths.
        self::assertContains(DoNotIncludeTests::class, $classes);
    }

    public function test_three_level_chain_resolves_deeply(): void
    {
        $config = AttributeResolver::resolveAnalyzeClasses(ThreeLevelLeaf::class);
        // Middle override of paths beats grandparent's paths.
        self::assertSame(['middle/'], $config->paths);

        $options = AttributeResolver::resolveImportOptions(ThreeLevelLeaf::class);
        $classes = array_map(static fn ($o): string => $o::class, $options);
        // All three levels' options are collected.
        self::assertContains(DoNotIncludeTests::class, $classes);
        self::assertContains(DoNotIncludeVendor::class, $classes);
    }
}

#[AnalyzeClasses(paths: ['src/'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
abstract class InheritanceBase extends ArchTestCase
{
}

final class LeafInheritsAll extends InheritanceBase
{
}

#[AnalyzeClasses(paths: ['custom/'])]
final class LeafOverridesPaths extends InheritanceBase
{
}

#[AnalyzeClasses(paths: ['top/'])]
#[DoNotIncludeTests]
abstract class TopLevel extends ArchTestCase
{
}

#[AnalyzeClasses(paths: ['middle/'])]
#[DoNotIncludeVendor]
abstract class MiddleLevel extends TopLevel
{
}

final class ThreeLevelLeaf extends MiddleLevel
{
}
