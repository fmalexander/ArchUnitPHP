<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\PHPUnit\Internal\AttributeResolver;
use ArchUnitPhp\PHPUnit\Internal\FailureMessageRenderer;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

/**
 * Abstract base for PHPUnit-driven architecture tests. Subclasses:
 *
 *   - Declare paths via `#[AnalyzeClasses(paths: [...])]`.
 *   - Declare filters via flat `#[ImportOption-impl]` attributes
 *     (`#[DoNotIncludeTests]`, `#[DoNotIncludeVendor]`,
 *     `#[OnlyIncludePath('#^Domain/#')]`, etc.).
 *   - Write regular `test*` methods, optionally tagged with PHPUnit's
 *     `#[Group('slow')]` for filtering.
 *   - Inside test methods call `$this->assertRule($rule)` to run an
 *     `ArchRule` against the imported classes.
 *
 * Inheritance is supported: an abstract `ProjectArchTestCase extends
 * ArchTestCase` can declare shared options that propagate to leaf test
 * classes. See `Internal\AttributeResolver` for the override-vs-augment
 * semantics (paths override, options augment + dedup).
 *
 * Example:
 *
 * ```php
 * #[AnalyzeClasses(paths: ['src/'])]
 * #[DoNotIncludeTests]
 * #[DoNotIncludeVendor]
 * final class ArchitectureTest extends ArchTestCase
 * {
 *     public function testApiDoesNotDependOnInternal(): void
 *     {
 *         $this->assertRule(
 *             ArchRuleDefinition::noClasses()
 *                 ->that()->resideInANamespace('App\Api\..')
 *                 ->should()->dependOnClassesThat()->resideInANamespace('App\Internal\..'),
 *         );
 *     }
 * }
 * ```
 */
abstract class ArchTestCase extends TestCase
{
    /**
     * Returns the imported `PhpClasses` for this test class. Lazy: the import
     * runs on first call and is cached process-globally via `ClassCache` —
     * subsequent calls (in the same test method, the same class, or any
     * other test class with the same resolved paths + options) reuse the
     * same instance.
     */
    final protected function importedClasses(): PhpClasses
    {
        $config = AttributeResolver::resolveAnalyzeClasses(static::class);
        $options = AttributeResolver::resolveImportOptions(static::class);
        return ClassCache::shared()->getClasses($config->paths, $options);
    }

    /**
     * Run `$rule` against this class's imported `PhpClasses`. Pass on
     * satisfaction; throw `AssertionFailedError` (PHPUnit-native test
     * failure) on violation. The failure message comes from
     * `FailureMessageRenderer` and includes rule description, violation
     * count, and per-violation source-location-aware lines.
     */
    final protected function assertRule(ArchRule $rule): void
    {
        $result = $rule->evaluate($this->importedClasses());
        // Record the rule check as a single assertion so PHPUnit doesn't flag
        // satisfied tests as risky. We count it after `evaluate()` returns —
        // an unexpected exception there should not be conflated with an
        // architecture-rule check having occurred.
        $this->addToAssertionCount(1);
        if ($result->hasViolation()) {
            throw new AssertionFailedError(FailureMessageRenderer::render($result));
        }
    }
}
