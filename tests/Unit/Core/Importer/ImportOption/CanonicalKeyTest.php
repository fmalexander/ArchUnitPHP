<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Importer\ImportOption;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Core\Importer\ImportOption\ExcludeMatchingPath;
use ArchUnitPhp\Core\Importer\ImportOption\FromComposerAutoload;
use ArchUnitPhp\Core\Importer\ImportOption\IgnoreDocblockTypes;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludePath;
use ArchUnitPhp\Core\Importer\ImportOption\OnlyIncludeTests;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DoNotIncludeTests::class)]
#[CoversClass(DoNotIncludeVendor::class)]
#[CoversClass(IgnoreDocblockTypes::class)]
#[CoversClass(OnlyIncludePath::class)]
#[CoversClass(OnlyIncludeTests::class)]
#[CoversClass(ExcludeMatchingPath::class)]
#[CoversClass(FromComposerAutoload::class)]
final class CanonicalKeyTest extends TestCase
{
    public function test_zero_arg_options_use_class_name_as_key(): void
    {
        self::assertSame(DoNotIncludeTests::class, (new DoNotIncludeTests())->canonicalKey());
        self::assertSame(DoNotIncludeVendor::class, (new DoNotIncludeVendor())->canonicalKey());
        self::assertSame(IgnoreDocblockTypes::class, (new IgnoreDocblockTypes())->canonicalKey());
        self::assertSame(OnlyIncludeTests::class, (new OnlyIncludeTests())->canonicalKey());
    }

    public function test_only_include_tests_and_do_not_include_tests_have_distinct_keys(): void
    {
        self::assertNotSame(
            (new DoNotIncludeTests())->canonicalKey(),
            (new OnlyIncludeTests())->canonicalKey(),
        );
    }

    public function test_zero_arg_options_with_same_class_have_equal_keys(): void
    {
        self::assertSame(
            (new DoNotIncludeTests())->canonicalKey(),
            (new DoNotIncludeTests())->canonicalKey(),
        );
    }

    public function test_only_include_path_folds_pattern_into_key(): void
    {
        $a = new OnlyIncludePath('#^Domain/#');
        $b = new OnlyIncludePath('#^Application/#');
        self::assertNotSame($a->canonicalKey(), $b->canonicalKey());
        self::assertStringContainsString('#^Domain/#', $a->canonicalKey());
    }

    public function test_only_include_path_pattern_order_does_not_matter(): void
    {
        $a = new OnlyIncludePath('#^Domain/#', '#^Application/#');
        $b = new OnlyIncludePath('#^Application/#', '#^Domain/#');
        self::assertSame($a->canonicalKey(), $b->canonicalKey());
    }

    public function test_only_include_path_key_includes_length_prefix(): void
    {
        // Defense-in-depth: canonical keys length-prefix each pattern so two
        // patterns can never collide with a single pattern containing the
        // separator byte. Constructing a real collision input is blocked by
        // PCRE validation (regexes can't carry arbitrary control bytes), so
        // we verify the encoding shape directly: length prefixes are present.
        $option = new OnlyIncludePath('#a#', '#bb#');
        self::assertMatchesRegularExpression('/3:#a#/', $option->canonicalKey());
        self::assertMatchesRegularExpression('/4:#bb#/', $option->canonicalKey());
    }

    public function test_exclude_matching_path_folds_pattern_into_key(): void
    {
        $a = new ExcludeMatchingPath('#^Generated/#');
        $b = new ExcludeMatchingPath('#^Legacy/#');
        self::assertNotSame($a->canonicalKey(), $b->canonicalKey());
        self::assertStringContainsString('#^Generated/#', $a->canonicalKey());
    }

    public function test_exclude_matching_path_and_only_include_path_with_same_pattern_have_distinct_keys(): void
    {
        $exclude = new ExcludeMatchingPath('#^Domain/#');
        $include = new OnlyIncludePath('#^Domain/#');
        self::assertNotSame($exclude->canonicalKey(), $include->canonicalKey());
    }

    public function test_from_composer_autoload_uses_realpath_in_key(): void
    {
        $tmp = sys_get_temp_dir() . '/' . uniqid('archunitphp-canonical-key-', true);
        @mkdir($tmp, 0o777, true);
        try {
            file_put_contents($tmp . '/composer.json', json_encode([
                'autoload' => ['psr-4' => ['App\\' => 'src/']],
            ], JSON_THROW_ON_ERROR));
            @mkdir($tmp . '/src', 0o777, true);

            $real = realpath($tmp . '/composer.json');
            self::assertIsString($real);

            $option = new FromComposerAutoload($tmp . '/composer.json');
            self::assertStringContainsString($real, $option->canonicalKey());
        } finally {
            @unlink($tmp . '/composer.json');
            @rmdir($tmp . '/src');
            @rmdir($tmp);
        }
    }

    public function test_from_composer_autoload_distinguishes_includeDev(): void
    {
        $tmp = sys_get_temp_dir() . '/' . uniqid('archunitphp-canonical-key-', true);
        @mkdir($tmp, 0o777, true);
        try {
            file_put_contents($tmp . '/composer.json', json_encode([
                'autoload' => ['psr-4' => ['App\\' => 'src/']],
                'autoload-dev' => ['psr-4' => ['App\\Tests\\' => 'tests/']],
            ], JSON_THROW_ON_ERROR));
            @mkdir($tmp . '/src', 0o777, true);
            @mkdir($tmp . '/tests', 0o777, true);

            $a = new FromComposerAutoload($tmp . '/composer.json', includeDev: false);
            $b = new FromComposerAutoload($tmp . '/composer.json', includeDev: true);
            self::assertNotSame($a->canonicalKey(), $b->canonicalKey());
        } finally {
            @unlink($tmp . '/composer.json');
            @rmdir($tmp . '/src');
            @rmdir($tmp . '/tests');
            @rmdir($tmp);
        }
    }

    public function test_from_composer_autoload_distinguishes_different_autoload_directories(): void
    {
        $tmp = sys_get_temp_dir() . '/' . uniqid('archunitphp-canonical-key-', true);
        @mkdir($tmp, 0o777, true);
        @mkdir($tmp . '/src', 0o777, true);
        @mkdir($tmp . '/lib', 0o777, true);
        try {
            file_put_contents($tmp . '/composer.json', json_encode([
                'autoload' => ['psr-4' => ['App\\' => 'src/']],
            ], JSON_THROW_ON_ERROR));
            $first = new FromComposerAutoload($tmp . '/composer.json');

            file_put_contents($tmp . '/composer.json', json_encode([
                'autoload' => ['psr-4' => ['App\\' => 'src/', 'Generated\\' => 'lib/']],
            ], JSON_THROW_ON_ERROR));
            $second = new FromComposerAutoload($tmp . '/composer.json');

            self::assertNotSame(
                $first->canonicalKey(),
                $second->canonicalKey(),
                'Same composer.json path with rewritten autoload section must produce a different key.',
            );
        } finally {
            @unlink($tmp . '/composer.json');
            @rmdir($tmp . '/src');
            @rmdir($tmp . '/lib');
            @rmdir($tmp);
        }
    }

    public function test_from_composer_autoload_key_includes_length_prefixed_directories(): void
    {
        $tmp = sys_get_temp_dir() . '/' . uniqid('archunitphp-canonical-key-', true);
        @mkdir($tmp, 0o777, true);
        @mkdir($tmp . '/src', 0o777, true);
        try {
            file_put_contents($tmp . '/composer.json', json_encode([
                'autoload' => ['psr-4' => ['App\\' => 'src/']],
            ], JSON_THROW_ON_ERROR));

            $option = new FromComposerAutoload($tmp . '/composer.json');
            $resolvedSrc = realpath($tmp . '/src');
            self::assertIsString($resolvedSrc);

            $expectedSegment = strlen($resolvedSrc) . ':' . $resolvedSrc;
            self::assertStringContainsString($expectedSegment, $option->canonicalKey());
        } finally {
            @unlink($tmp . '/composer.json');
            @rmdir($tmp . '/src');
            @rmdir($tmp);
        }
    }
}
