<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end coverage for `ClassesShould::onlyBeAccessed()` clause flattening.
 *
 * The clause exposes `byClassesThat($predicate)` and `byMethodsThat($predicate)`
 * — each terminal materializes the corresponding `ArchConditions` factory and
 * resumes the rule chain through `ClassesShouldConjunction`.
 */
final class OnlyBeAccessedClauseTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures/importer/accesses';

    public function test_only_be_accessed_by_classes_that_namespace_passes(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        $rule = A::classes()
            ->that()->haveSimpleName('Target')
            ->should()->onlyBeAccessed()->byClassesThat(
                PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Tests.Fixtures.importer.accesses'),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_only_be_accessed_by_classes_that_violates_for_external_namespace(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Origin accesses Target — but Origin is NOT in 'forbidden' namespace,
        // so onlyBeAccessed by classes in 'forbidden' should violate.
        $rule = A::classes()
            ->that()->haveSimpleName('Target')
            ->should()->onlyBeAccessed()->byClassesThat(
                PhpClassLikePredicates::resideInNamespace('Some.Forbidden.Namespace'),
            );

        self::assertTrue($rule->evaluate($classes)->hasViolation());
    }

    public function test_only_be_accessed_by_methods_that_skips_class_level_edges(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);

        // Every method touching Target is in Origin::*; this rule passes
        // (class-level edges have null origin and are ignored).
        /** @var DescribedPredicate<PhpMethod> $inOrigin */
        $inOrigin = DescribedPredicate::describe(
            'declared in Origin',
            static fn (PhpMethod $m): bool => $m->getOwner()->getSimpleName() === 'Origin',
        );

        $rule = A::classes()
            ->that()->haveSimpleName('Target')
            ->should()->onlyBeAccessed()->byMethodsThat($inOrigin);

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_only_be_accessed_returns_chain_for_andShould(): void
    {
        // The clause's terminal returns ClassesShouldConjunction, so andShould()
        // resumes with another condition.
        $rule = A::classes()
            ->that()->haveSimpleName('Target')
            ->should()->onlyBeAccessed()->byClassesThat(
                PhpClassLikePredicates::resideInNamespace('ArchUnitPhp..'),
            )
            ->andShould()->bePublic();

        self::assertStringContainsString('only be accessed by classes that reside in namespace', $rule->getDescription());
        self::assertStringContainsString('be public', $rule->getDescription());
    }
}
