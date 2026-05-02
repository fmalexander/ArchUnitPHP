<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit\Internal;

use ArchUnitPhp\Core\Importer\ImportOption;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;

/**
 * Walks a test class's inheritance chain and reads its `#[AnalyzeClasses]` and
 * `#[ImportOption-impl]` attributes. Centralizes the override-vs-augment
 * semantics:
 *
 *   - **Paths** (from `#[AnalyzeClasses]`): nearest non-empty wins. The leaf
 *     class's `paths` overrides any parent declarations. If no class in the
 *     chain carries `#[AnalyzeClasses]`, `resolveAnalyzeClasses()` throws.
 *
 *   - **Import options** (any attribute whose class implements `ImportOption`):
 *     collected from every ancestor, child-first; de-duplicated by
 *     `canonicalKey()` so the same option declared on parent and child counts
 *     once.
 *
 * Multiple `#[AnalyzeClasses]` on a single class are rejected with a clear
 * error — use `paths: ['a', 'b']` for multiple paths instead.
 *
 * @internal
 */
final class AttributeResolver
{
    /**
     * @param class-string $testClass
     */
    public static function resolveAnalyzeClasses(string $testClass): AnalyzeClasses
    {
        $current = new \ReflectionClass($testClass);
        $leafMost = null;
        while ($current !== false) {
            $attrs = $current->getAttributes(AnalyzeClasses::class);
            if (count($attrs) > 1) {
                throw new \LogicException(sprintf(
                    'Class %s declares more than one #[AnalyzeClasses]; only one is allowed. Combine paths into a single attribute (paths: [\'a\', \'b\']).',
                    $current->getName(),
                ));
            }
            if ($attrs !== []) {
                $instance = $attrs[0]->newInstance();
                $leafMost ??= $instance;
                if ($instance->paths !== []) {
                    return $instance;
                }
            }
            $current = $current->getParentClass();
        }

        if ($leafMost !== null) {
            // Attribute exists but every occurrence has empty paths. Return
            // the leaf-most one — `ClassCache` short-circuits to an empty
            // `PhpClasses` for empty path lists, which is degenerate but
            // intentional (e.g., a base class for tests that resolve paths
            // dynamically and bypass the attribute machinery).
            return $leafMost;
        }

        throw new \LogicException(sprintf(
            'Class %s extends ArchTestCase but neither it nor any ancestor declares #[AnalyzeClasses(...)].',
            $testClass,
        ));
    }

    /**
     * @param  class-string $testClass
     * @return list<ImportOption>
     */
    public static function resolveImportOptions(string $testClass): array
    {
        /** @var array<string, ImportOption> $byKey */
        $byKey = [];
        $current = new \ReflectionClass($testClass);
        while ($current !== false) {
            $attrs = $current->getAttributes(ImportOption::class, \ReflectionAttribute::IS_INSTANCEOF);
            foreach ($attrs as $attr) {
                $option = $attr->newInstance();
                $key = $option->canonicalKey();
                // First-seen wins (child-first walk → child takes precedence
                // over parent for parameterized-option clashes).
                if (!isset($byKey[$key])) {
                    $byKey[$key] = $option;
                }
            }
            $current = $current->getParentClass();
        }

        return array_values($byKey);
    }
}
