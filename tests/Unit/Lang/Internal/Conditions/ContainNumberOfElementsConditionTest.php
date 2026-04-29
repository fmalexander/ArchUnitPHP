<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\Internal\Conditions\ContainNumberOfElementsCondition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Ports the count-aggregation slice of Java's `ArchConditionsTest`. Verifies
 * the lifecycle hooks (`init` resets, `check` accumulates, `finish` evaluates)
 * and the `acceptsEmptyInput` opt-in that lets `containNumberOfElements`
 * evaluate against empty inputs without tripping `failOnEmptyShould`.
 */
#[CoversClass(ContainNumberOfElementsCondition::class)]
final class ContainNumberOfElementsConditionTest extends TestCase
{
    /** @return DescribedPredicate<int> */
    private static function intEqualTo(int $expected): DescribedPredicate
    {
        /** @var DescribedPredicate<int> $pred */
        $pred = DescribedPredicate::equalTo($expected);
        return $pred;
    }

    public function test_emits_satisfied_event_when_count_matches(): void
    {
        $cond = new ContainNumberOfElementsCondition(self::intEqualTo(3));

        $events = new ConditionEvents();
        $cond->init([]);
        $cond->check('a', $events);
        $cond->check('b', $events);
        $cond->check('c', $events);
        $cond->finish($events);

        self::assertCount(1, $events->getEvents());
        self::assertCount(0, $events->getViolating());
    }

    public function test_emits_violation_when_count_does_not_match(): void
    {
        $cond = new ContainNumberOfElementsCondition(self::intEqualTo(7));

        $events = new ConditionEvents();
        $cond->init([]);
        $cond->check('a', $events);
        $cond->check('b', $events);
        $cond->finish($events);

        self::assertCount(1, $events->getViolating());
        $violation = $events->getViolating()[0];
        self::assertStringContainsString('2 element(s)', $violation->getDescriptionLines()[0]);
    }

    public function test_init_resets_count(): void
    {
        $cond = new ContainNumberOfElementsCondition(self::intEqualTo(0));

        $events1 = new ConditionEvents();
        $cond->init([]);
        $cond->check('a', $events1);
        $cond->finish($events1);
        self::assertCount(1, $events1->getViolating()); // count=1, predicate(0)=false → violation

        $events2 = new ConditionEvents();
        $cond->init([]);
        $cond->finish($events2);
        self::assertCount(0, $events2->getViolating()); // count=0 after reset, predicate(0)=true
    }

    public function test_accepts_empty_input(): void
    {
        $cond = new ContainNumberOfElementsCondition(self::intEqualTo(0));
        self::assertTrue($cond->acceptsEmptyInput());
    }

    public function test_description_includes_predicate_description(): void
    {
        $cond = new ContainNumberOfElementsCondition(self::intEqualTo(5));
        self::assertStringContainsString('contain number of elements', $cond->getDescription());
        self::assertStringContainsString('equal to', $cond->getDescription());
    }
}
