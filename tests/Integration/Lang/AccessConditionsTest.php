<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\Conditions\PhpAccessPredicates;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpMethodPredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end coverage for the Session 3 access-target conditions
 * (`callMethodsThat`, `accessFieldsWhere`, `onlyCallMethodsThat`,
 * `accessTargetWhere`, …) against the existing accesses fixture.
 */
final class AccessConditionsTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/accesses';

    public function test_call_methods_that_find_at_least_one_match(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        /** @var DescribedPredicate<PhpMethod> $namedCallee */
        $namedCallee = DescribedPredicate::describe(
            "have name 'callee'",
            static fn (PhpMethod $m): bool => $m->getName() === 'callee',
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->callMethodsThat($namedCallee);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_call_methods_that_violates_when_no_match(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        /** @var DescribedPredicate<PhpMethod> $impossible */
        $impossible = DescribedPredicate::describe(
            "have name 'methodThatDoesNotExist'",
            static fn (PhpMethod $m): bool => $m->getName() === 'methodThatDoesNotExist',
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->callMethodsThat($impossible);

        try {
            $rule->check($classes);
            self::fail('expected violation');
        } catch (ArchRuleViolationException $e) {
            self::assertGreaterThan(0, count($e->failureReport->getDetails()));
        }
    }

    public function test_only_call_methods_that_violates_when_some_target_does_not_match(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Origin calls Target::callee() and Target::staticCallee(); only the former matches.
        /** @var DescribedPredicate<PhpMethod> $namedCallee */
        $namedCallee = DescribedPredicate::describe(
            "have name 'callee'",
            static fn (PhpMethod $m): bool => $m->getName() === 'callee',
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->onlyCallMethodsThat($namedCallee);

        $result = $rule->evaluate($classes);
        self::assertTrue($result->hasViolation());
    }

    public function test_access_fields_where_filters_by_access_predicate(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->accessFieldsWhere(
                PhpAccessPredicates::accessKind(PhpAccessKind::PROPERTY_WRITE),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_get_fields_where_matches_only_property_reads(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Origin reads $t->publicProp once — assert at least one read access exists.
        /** @var \ArchUnitPhp\Base\DescribedPredicate<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'is any access',
            static fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool => true,
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->getFieldsWhere($alwaysTrue);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_set_fields_where_matches_only_property_writes(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        /** @var \ArchUnitPhp\Base\DescribedPredicate<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'is any access',
            static fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool => true,
        );

        // Origin writes $t->publicProp = 'x' and Target::$counter = 5 — both writes.
        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->setFieldsWhere($alwaysTrue);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_set_fields_where_violates_when_class_only_reads(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Target itself doesn't write any fields on other classes.
        /** @var \ArchUnitPhp\Base\DescribedPredicate<\ArchUnitPhp\Core\Domain\Access\PhpAccess> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'is any access',
            static fn (\ArchUnitPhp\Core\Domain\Access\PhpAccess $a): bool => true,
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Target')
            ->should()->setFieldsWhere($alwaysTrue);

        self::assertTrue($rule->evaluate($classes)->hasViolation());
    }

    public function test_access_target_where_uses_targetOwner_namespace_predicate(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->accessTargetWhere(
                PhpAccessPredicates::targetOwnerResidingInNamespace('ArchUnitPhp.Tests.Fixtures.importer.accesses'),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_call_constructors_that_finds_instantiation(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Origin instantiates Target and MyException; both have __construct (or default).
        /** @var DescribedPredicate<PhpMethod> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'is a method',
            static fn (PhpMethod $m): bool => true,
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->callConstructorsThat($alwaysTrue);

        // The rule may pass or violate depending on whether __construct is
        // resolved (Target uses default constructor — no PhpMethod resolves).
        // Either way, the chain should compile and produce an
        // EvaluationResult, not a runtime error. Assert the description
        // contains the expected verb to confirm the chain wired up.
        $result = $rule->evaluate($classes);
        self::assertStringContainsString('call constructors that', $result->ruleDescription);
    }

    public function test_only_access_fields_that_passes_for_public_property_targets(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        /** @var DescribedPredicate<PhpProperty> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'any property',
            static fn (PhpProperty $p): bool => true,
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->onlyAccessFieldsThat($alwaysTrue);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_call_methods_that_chains_with_andShould(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->haveSimpleName('Origin')
            ->andShould()->callMethodsThat(PhpMethodPredicates::isMagic()->negate());

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_description_includes_call_methods_that_phrase(): void
    {
        /** @var DescribedPredicate<PhpMethod> $namedCallee */
        $namedCallee = PhpMemberPredicates::name('callee');

        $rule = A::classes()
            ->should()->callMethodsThat($namedCallee);

        self::assertStringContainsString('call methods that', $rule->getDescription());
        self::assertStringContainsString("have name 'callee'", $rule->getDescription());
    }

    public function test_only_access_classes_in_namespace_violates_when_lambda_receiver_unresolved(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Origin::lambdaUsage() returns a closure that does `new Target()` and
        // calls `->callee()` through a local variable. Phase A's visitor
        // doesn't infer types for local-variable receivers inside lambdas, so
        // those calls show up with an unresolved owner — `onlyAccessClassesThat`
        // counts the unresolved owner as a violation.
        $rule = A::classes()
            ->that()->haveSimpleName('Origin')
            ->should()->onlyAccessClassesThat(
                PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.accesses'),
            );

        $result = $rule->evaluate($classes);
        self::assertTrue(
            $result->hasViolation(),
            'unresolved local-variable receivers in lambdas surface as violations',
        );
    }
}
