<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * DSL chain combinator tests: `noClasses()`, `andShould()` / `orShould()`,
 * `because()` description rendering, complex predicate compositions.
 */
final class DslChainsTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';

    public function test_no_classes_chain_negates_the_condition(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // PoliteGreeter is final, Greeter is an interface (not final), Color is enum.
        // "no classes should be final" violates because PoliteGreeter is final.
        $rule = A::noClasses()->should()->beFinal();
        self::assertTrue($rule->evaluate($classes)->hasViolation());

        // "no classes should be readonly" passes — none of the fixtures are readonly classes.
        $passingRule = A::noClasses()->should()->beReadonly();
        $passingRule->check($classes);
        self::assertFalse($passingRule->evaluate($classes)->hasViolation());
    }

    public function test_no_classes_with_that_chain(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // "no classes that have name 'PoliteGreeter' should be an interface"
        // — PoliteGreeter is a class, not an interface, so this passes.
        $rule = A::noClasses()->that()->haveSimpleName('PoliteGreeter')->should()->beAnInterface();
        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_and_should_combines_conditions(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // PoliteGreeter is final and is not an interface — both conditions hold.
        $rule = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->beFinal()
            ->andShould()->notBeAnInterface();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_because_clause_appears_in_description(): void
    {
        $rule = A::classes()
            ->that()->resideInANamespace('App.Service')
            ->should()->bePublic()
            ->because('public services are part of the API contract');

        $description = $rule->getDescription();
        self::assertStringContainsString('because public services are part of the API contract', $description);
    }

    public function test_predicate_and_chain_filters_intersection(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Filter to interfaces named 'Greeter' — only one matches.
        $rule = A::classes()
            ->that()->areInterfaces()
            ->and()->haveSimpleName('Greeter')
            ->should()->beAnInterface();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_namespace_alias_resideInAPackage_works_like_namespace(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Java vocabulary: `resideInAPackage`. PHP equivalent.
        $rule = A::classes()
            ->that()->resideInAPackage('ArchUnitPhp..')
            ->should()->haveNameMatching('/.+/');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_as_overrides_full_description(): void
    {
        $rule = A::classes()
            ->that()->resideInANamespace('App.Foo')
            ->should()->bePublic()
            ->as('a custom description for this rule');

        self::assertSame('a custom description for this rule', $rule->getDescription());
    }
}
