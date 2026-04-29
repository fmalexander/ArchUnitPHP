<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use ArchUnitPhp\Tests\Fixtures\dsl\multiattributes\MultiRoutedController;
use ArchUnitPhp\Tests\Fixtures\dsl\multiattributes\RouteAttribute;
use ArchUnitPhp\Tests\Fixtures\dsl\multiattributes\SingleRoutedController;
use PHPUnit\Framework\TestCase;

/**
 * Pins repeatable-attribute matching semantics. PHP allows the same
 * attribute to be applied multiple times to the same target when marked
 * `IS_REPEATABLE`; the importer must surface every occurrence, and DSL
 * predicates that ask "is annotated with X" must match if *any* repeated
 * occurrence matches.
 *
 * Phase B-prep tests in PhpClassTest already pin the
 * `getAttributesOfType` repeated-occurrence semantics; this file lifts the
 * same coverage to the integration layer with a real fixture parsed
 * end-to-end through the importer + DSL.
 */
final class MultiAttributeFixtureTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/dsl/multiattributes';

    public function test_get_attributes_of_type_returns_every_repeated_occurrence(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $controller = $classes->get(MultiRoutedController::class);

        $routes = $controller->getAttributesOfType(RouteAttribute::class);

        self::assertCount(3, $routes);
    }

    public function test_is_annotated_with_matches_when_any_repeated_attribute_matches(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $multi = $classes->get(MultiRoutedController::class);
        $single = $classes->get(SingleRoutedController::class);

        self::assertTrue($multi->isAnnotatedWith(RouteAttribute::class));
        self::assertTrue($single->isAnnotatedWith(RouteAttribute::class));
    }

    public function test_dsl_be_annotated_with_matches_repeated_attribute_targets(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Both fixture classes carry the attribute (one once, one three times).
        // The rule should pass for both — `beAnnotatedWith` is a
        // single-attribute presence test, not a count.
        $rule = A::classes()
            ->that()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.dsl.multiattributes..')
            ->and()->areNotInterfaces()
            ->and()->doNotHaveSimpleName('RouteAttribute')
            ->should()->beAnnotatedWith(RouteAttribute::class);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
