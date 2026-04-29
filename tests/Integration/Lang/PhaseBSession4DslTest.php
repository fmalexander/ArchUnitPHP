<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use ArchUnitPhp\Lang\Syntax\Internal\ClassesTransformers;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end coverage for the Phase B Session 4 parity additions:
 * `containNumberOfElements`, `ArchRuleDefinition::all/no/theClass/noClass`.
 */
final class PhaseBSession4DslTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';

    /** @return DescribedPredicate<int> */
    private static function intGreaterThan(int $value): DescribedPredicate
    {
        /** @var DescribedPredicate<int> $pred */
        $pred = DescribedPredicate::greaterThan($value);
        return $pred;
    }

    /** @return DescribedPredicate<int> */
    private static function intGreaterThanOrEqualTo(int $value): DescribedPredicate
    {
        /** @var DescribedPredicate<int> $pred */
        $pred = DescribedPredicate::greaterThanOrEqualTo($value);
        return $pred;
    }

    /** @return DescribedPredicate<int> */
    private static function intEqualTo(int $value): DescribedPredicate
    {
        /** @var DescribedPredicate<int> $pred */
        $pred = DescribedPredicate::equalTo($value);
        return $pred;
    }

    // --------------------------------------------------------- containNumberOfElements

    public function test_contain_number_of_elements_passes_when_count_matches(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.importer.sample')
            ->should()->containNumberOfElements(self::intGreaterThan(0));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_contain_number_of_elements_violates_when_count_misses(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.importer.sample')
            ->should()->containNumberOfElements(self::intEqualTo(99));

        self::expectException(ArchRuleViolationException::class);
        $rule->check($classes);
    }

    public function test_contain_number_of_elements_zero_with_empty_input_does_not_trip_failOnEmptyShould(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // The that-clause filters to a namespace that doesn't exist — input is empty.
        // Under the default `failOnEmptyShould=true` config a normal rule would fire
        // an empty-input violation, but `containNumberOfElements` accepts empty input
        // and the predicate `equalTo(0)` is satisfied.
        $rule = A::classes()
            ->that()->resideInANamespace('Some.Nonexistent.Namespace..')
            ->should()->containNumberOfElements(self::intEqualTo(0));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_contain_number_of_elements_on_methods_subject(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::methods()
            ->that()->areDeclaredInClassesThat(PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.sample'))
            ->should()->containNumberOfElements(self::intGreaterThan(0));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_contain_number_of_elements_on_fields_subject(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::fields()
            ->that()->areDeclaredInClassesThat(PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.sample'))
            ->should()->containNumberOfElements(self::intGreaterThanOrEqualTo(0));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    // --------------------------------------------------------- theClass / noClass

    public function test_theClass_targets_a_single_class(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::theClass('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter')
            ->should()->haveSimpleName('Greeter');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_theClass_violates_when_assertion_fails(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::theClass('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter')
            ->should()->haveSimpleName('NotGreeter');

        self::expectException(ArchRuleViolationException::class);
        $rule->check($classes);
    }

    public function test_noClass_inverts_the_should_clause(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // "no class named Greeter should have simple name 'NotGreeter'" — passes.
        $rule = A::noClass('ArchUnitPhp\\Tests\\Fixtures\\importer\\sample\\Greeter')
            ->should()->haveSimpleName('NotGreeter');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    // --------------------------------------------------------- all / no (raw transformer)

    public function test_all_with_classes_transformer_runs_raw_predicate_rule(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::all(ClassesTransformers::classes())
            ->that(PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.sample'))
            ->should(\ArchUnitPhp\Lang\Conditions\ArchConditions::fromPredicate(
                PhpClassLikePredicates::nameMatching('/.+/'),
            ));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_no_with_classes_transformer_inverts_the_should_clause(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // "no classes residing in the sample namespace should have name matching '^Z'" — passes.
        $rule = A::no(ClassesTransformers::classes())
            ->that(PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.sample'))
            ->should(\ArchUnitPhp\Lang\Conditions\ArchConditions::fromPredicate(
                PhpClassLikePredicates::nameMatching('/^Z/'),
            ));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_all_with_chained_and_or_predicates(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        /** @var DescribedPredicate<PhpClassLike> $namespacePredicate */
        $namespacePredicate = PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.sample');
        /** @var DescribedPredicate<PhpClassLike> $excludeTrait */
        $excludeTrait = PhpClassLikePredicates::isTrait()->negate();

        $rule = A::all(ClassesTransformers::classes())
            ->that($namespacePredicate)
            ->and($excludeTrait)
            ->should(\ArchUnitPhp\Lang\Conditions\ArchConditions::fromPredicate(
                PhpClassLikePredicates::nameMatching('/.+/'),
            ));

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
