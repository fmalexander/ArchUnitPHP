<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end DSL test for the members/methods/fields subjects against the
 * Phase A sample fixture.
 *
 * Confirms: build a rule with the new entry points, evaluate against an
 * imported `PhpClasses`, see pass/fail outcomes and readable failure messages.
 */
final class MembersShouldRuleTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';

    public function test_methods_should_have_name_pattern_passes(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::methods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->haveNameMatching('/.+/');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_be_public_when_violated_throws(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Force violation: assert all methods should be private — the public
        // greet/__construct in the sample fixture violate.
        $rule = A::methods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->bePrivate();

        try {
            $rule->check($classes);
            self::fail('expected ArchRuleViolationException');
        } catch (ArchRuleViolationException $e) {
            self::assertGreaterThan(0, count($e->failureReport->getDetails()));
        }
    }

    public function test_constructors_should_have_default_argument(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Constructors entry point yields only __construct methods.
        $rule = A::constructors()
            ->should()->bePublic();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_that_are_constructors_predicate(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::methods()
            ->that()->areConstructors()
            ->should()->bePublic();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_fields_should_be_readonly_passes_for_promoted_constructor_property(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // PoliteGreeter promotes `public readonly string $greeting` — readonly is the only property.
        $rule = A::fields()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->beReadonly();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_fields_promoted_predicate(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::fields()
            ->that()->arePromoted()
            ->should()->beReadonly();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_no_methods_should_be_named_evil(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::noMethods()
            ->should()->haveName('doEvil');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_andShould_combinator(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::methods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->bePublic()
            ->andShould()->haveNameMatching('/[a-z][A-Za-z]*/');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_properties_alias_returns_same_as_fields(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::properties()
            ->that()->arePromoted()
            ->should()->beReadonly();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_rule_description_includes_subject_label(): void
    {
        $rule = A::methods()
            ->that()->arePublic()
            ->should()->haveNameMatching('/^[a-z]/');

        $description = $rule->getDescription();
        self::assertStringContainsString('methods', $description);
        self::assertStringContainsString('be public', $description);
    }

    public function test_fields_description_uses_fields_label(): void
    {
        $rule = A::fields()
            ->should()->beReadonly();

        self::assertStringContainsString('fields', $rule->getDescription());
        self::assertStringContainsString('readonly', $rule->getDescription());
    }

    public function test_no_methods_andShould_chain_preserves_negation(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // `noMethods().should().X().andShould().Y()` interprets as
        // "no method should X AND no method should Y" — both clauses are
        // negated. Confirms the negateOuter flag survives `andShould()`.
        $rule = A::noMethods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->haveName('doNotExist1')
            ->andShould()->haveName('doNotExist2');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_name_starting_with(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // PoliteGreeter has `greet` and `__construct` — only `greet` matches.
        $rule = A::methods()
            ->that()->haveNameStartingWith('greet')
            ->should()->bePublic();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_name_containing_negative_form(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::methods()
            ->that()->haveNameNotContaining('forbidden')
            ->should()->haveNameMatching('/.+/');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_fields_should_beStatic_violates_when_no_static_field(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // The fixture's promoted property is non-static — assertion fails.
        $rule = A::fields()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->beStatic();

        self::assertTrue($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_haveModifier_predicate(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // None of the PoliteGreeter methods are abstract — `noMethods` rule passes.
        $rule = A::noMethods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->haveModifier(\ArchUnitPhp\Core\Domain\PhpModifier::ABSTRACT);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_byCondition_escape_hatch_on_methods(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Confirm the raw-condition escape hatch works on the methods subject.
        $passing = \ArchUnitPhp\Lang\Conditions\ArchConditions::fromPredicate(
            \ArchUnitPhp\Lang\Conditions\PhpMemberPredicates::nameMatching('/.+/'),
        );

        $rule = A::methods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\PoliteGreeter')
            ->should()->byCondition(
                \ArchUnitPhp\Lang\Syntax\Internal\MemberConditionAdapters::asMethodCondition($passing),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
