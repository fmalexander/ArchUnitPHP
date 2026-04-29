<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\Internal\Conditions\ClassAccessTargetCondition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassAccessTargetCondition::class)]
final class ClassAccessTargetConditionTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../../Fixtures/importer/accesses';

    public function test_any_mode_emits_violation_when_no_access_matches(): void
    {
        $origin = $this->loadOrigin();
        /** @var DescribedPredicate<PhpAccess> $impossible */
        $impossible = DescribedPredicate::describe(
            'is impossible',
            static fn (PhpAccess $a): bool => false,
        );

        $cond = new ClassAccessTargetCondition($impossible, null, only: false, verbDescription: 'access target where');
        $events = new ConditionEvents();
        $cond->check($origin, $events);

        self::assertTrue($events->containViolation());
    }

    public function test_any_mode_emits_satisfied_for_each_match(): void
    {
        $origin = $this->loadOrigin();
        /** @var DescribedPredicate<PhpAccess> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'is always',
            static fn (PhpAccess $a): bool => true,
        );

        $cond = new ClassAccessTargetCondition($alwaysTrue, null, only: false, verbDescription: 'access target where');
        $events = new ConditionEvents();
        $cond->check($origin, $events);

        self::assertFalse($events->containViolation());
        self::assertGreaterThan(0, count($events->getAllowed()));
    }

    public function test_only_mode_emits_violation_for_non_matching(): void
    {
        $origin = $this->loadOrigin();
        /** @var DescribedPredicate<PhpAccess> $methodCallOnly */
        $methodCallOnly = DescribedPredicate::describe(
            'is method call',
            static fn (PhpAccess $a): bool => $a->getKind() === PhpAccessKind::METHOD_CALL,
        );

        $cond = new ClassAccessTargetCondition($methodCallOnly, null, only: true, verbDescription: 'only-mode');
        $events = new ConditionEvents();
        $cond->check($origin, $events);

        // Origin has lots of non-method-call accesses (instantiations, property
        // reads, …); only-mode should produce violation events for those.
        self::assertTrue($events->containViolation());
    }

    public function test_kind_filter_narrows_inspected_set(): void
    {
        $origin = $this->loadOrigin();
        /** @var DescribedPredicate<PhpAccess> $alwaysTrue */
        $alwaysTrue = DescribedPredicate::describe(
            'always',
            static fn (PhpAccess $a): bool => true,
        );

        // Filter to instantiations only — Origin instantiates Target & MyException.
        $cond = new ClassAccessTargetCondition(
            $alwaysTrue,
            [PhpAccessKind::INSTANTIATION],
            only: false,
            verbDescription: 'call constructor where',
        );
        $events = new ConditionEvents();
        $cond->check($origin, $events);

        self::assertFalse($events->containViolation());
        // Each satisfied event corresponds to one INSTANTIATION access on Origin.
        self::assertGreaterThanOrEqual(2, count($events->getAllowed()));
    }

    private function loadOrigin(): \ArchUnitPhp\Core\Domain\PhpClassLike
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        foreach ($classes as $cls) {
            if ($cls->getSimpleName() === 'Origin') {
                return $cls;
            }
        }
        self::fail('no Origin class in fixture');
    }
}
