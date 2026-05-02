<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit;

/**
 * Class-level attribute that declares which paths a Phase C `ArchTestCase`
 * subclass wants imported. The attribute carries paths only — `ImportOption`
 * filters are declared as separate, flat attributes on the same class
 * (e.g. `#[DoNotIncludeTests]`).
 *
 * Paths are filesystem locations (absolute or relative to the current working
 * directory at test-run time, typically the project root). Use compile-time
 * constants only; PHP attribute arguments must be constant expressions, so
 * `__DIR__ . '/../src'` works while `getenv('SRC_PATH')` does not. Users who
 * need runtime-dynamic paths drop to `ClassCache::shared()->getClasses(...)`
 * directly.
 *
 * Inheritance: `Internal\AttributeResolver` walks the test class's parent
 * chain. The nearest non-empty `#[AnalyzeClasses]` wins (subclass paths
 * override parent paths). If no class in the chain declares one, calling
 * `ArchTestCase::importedClasses()` throws `\LogicException`.
 *
 * Example:
 *
 * ```php
 * #[AnalyzeClasses(paths: ['src/'])]
 * #[DoNotIncludeTests]
 * #[DoNotIncludeVendor]
 * final class ArchitectureTest extends ArchTestCase { … }
 * ```
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AnalyzeClasses
{
    /**
     * @param list<string> $paths Filesystem paths to scan; non-empty entries only.
     */
    public function __construct(public array $paths = [])
    {
    }
}
