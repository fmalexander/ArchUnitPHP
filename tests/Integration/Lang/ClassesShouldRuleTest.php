<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end DSL test against the existing sample fixture.
 *
 * Confirms: build a rule, evaluate against an imported `PhpClasses`, see
 * pass/fail outcomes with the expected failure messages.
 */
final class ClassesShouldRuleTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';

    public function test_classes_in_namespace_should_have_simple_name_rule_passes_when_satisfied(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Every class in the sample namespace exists — assertion: they all have a non-empty simple name.
        $rule = A::classes()
            ->that()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.importer.sample')
            ->should()->haveNameMatching('/.+/');

        // Should not throw.
        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_no_classes_should_be_in_forbidden_namespace_passes_when_clean(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::noClasses()
            ->should()->resideInANamespace('Some.Forbidden.Namespace');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_violating_rule_throws_with_failure_report(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Forces a violation: every class in the fixture is in a sub-namespace
        // of `ArchUnitPhp\Tests`, so asserting they should NOT reside in
        // `ArchUnitPhp\..` makes the rule fail for every one of them.
        $rule = A::classes()
            ->should()->resideOutsideOfNamespace('ArchUnitPhp..');

        try {
            $rule->check($classes);
            self::fail('expected ArchRuleViolationException');
        } catch (ArchRuleViolationException $e) {
            $report = $e->failureReport;
            self::assertGreaterThan(0, count($report->getDetails()));
            self::assertStringContainsString('Architecture Violation', $report->toString());
            self::assertStringContainsString('Greeter', $report->toString());
        }
    }

    public function test_filter_chain_predicate_then_condition(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // PoliteGreeter is a final class, so this rule passes:
        $rule = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->beFinal();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_rule_description_matches_dsl_chain(): void
    {
        $rule = A::classes()
            ->that()->resideInANamespace('App.Service')
            ->should()->bePublic();

        $description = $rule->getDescription();
        self::assertStringContainsString('classes', $description);
        self::assertStringContainsString("reside in namespace 'App.Service'", $description);
        self::assertStringContainsString('be public', $description);
    }

    public function test_empty_input_violates_when_failOnEmptyShould_default(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Filter to a namespace nothing lives in: empty input → violation.
        $rule = A::classes()
            ->that()->resideInANamespace('Definitely.Not.Here')
            ->should()->bePublic();

        $result = $rule->evaluate($classes);
        self::assertTrue($result->hasViolation(), 'empty-should should default to a violation');
    }

    public function test_allow_empty_should_overrides_default(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->resideInANamespace('Definitely.Not.Here')
            ->should()->bePublic()
            ->allowEmptyShould(true);

        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
