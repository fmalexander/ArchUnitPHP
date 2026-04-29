<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\Internal\Conditions\AndCondition;
use ArchUnitPhp\Lang\Internal\Conditions\NeverCondition;
use ArchUnitPhp\Lang\Internal\Conditions\OrCondition;
use ArchUnitPhp\Lang\SimpleConditionEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AndCondition::class)]
#[CoversClass(OrCondition::class)]
#[CoversClass(NeverCondition::class)]
final class ArchConditionTest extends TestCase
{
    public function test_and_condition_violation_when_left_fails(): void
    {
        $left = new RecordingCondition('left', violateOn: ['x']);
        $right = new RecordingCondition('right', violateOn: []);
        $combined = new AndCondition($left, $right);

        $events = new ConditionEvents();
        $combined->check('x', $events);

        self::assertTrue($events->containViolation());
    }

    public function test_and_condition_violation_when_right_fails(): void
    {
        $left = new RecordingCondition('left', violateOn: []);
        $right = new RecordingCondition('right', violateOn: ['x']);
        $combined = new AndCondition($left, $right);

        $events = new ConditionEvents();
        $combined->check('x', $events);

        self::assertTrue($events->containViolation());
    }

    public function test_and_condition_passes_when_both_pass(): void
    {
        $left = new RecordingCondition('left', violateOn: []);
        $right = new RecordingCondition('right', violateOn: []);
        $combined = new AndCondition($left, $right);

        $events = new ConditionEvents();
        $combined->check('x', $events);

        self::assertFalse($events->containViolation());
    }

    public function test_or_condition_passes_when_either_passes(): void
    {
        $left = new RecordingCondition('left', violateOn: ['x']);
        $right = new RecordingCondition('right', violateOn: []);
        $combined = new OrCondition($left, $right);

        $events = new ConditionEvents();
        $combined->check('x', $events);

        self::assertFalse($events->containViolation());
    }

    public function test_or_condition_violates_when_both_fail(): void
    {
        $left = new RecordingCondition('left', violateOn: ['x']);
        $right = new RecordingCondition('right', violateOn: ['x']);
        $combined = new OrCondition($left, $right);

        $events = new ConditionEvents();
        $combined->check('x', $events);

        self::assertTrue($events->containViolation());
    }

    public function test_never_condition_inverts_violation_sense(): void
    {
        $inner = new RecordingCondition('passes', violateOn: []);
        $never = new NeverCondition($inner);

        $events = new ConditionEvents();
        $never->check('x', $events);

        self::assertTrue($events->containViolation(), 'inverting a passing condition produces a violation');
    }

    public function test_description_composes_for_and(): void
    {
        $left = new RecordingCondition('be public', violateOn: []);
        $right = new RecordingCondition('be final', violateOn: []);
        $combined = new AndCondition($left, $right);

        self::assertSame('be public and be final', $combined->getDescription());
    }

    public function test_init_lifecycle_called_through_chain(): void
    {
        $left = new RecordingCondition('left', violateOn: []);
        $right = new RecordingCondition('right', violateOn: []);
        $combined = new AndCondition($left, $right);

        $combined->init(['x', 'y']);

        self::assertSame(['x', 'y'], $left->initInputs);
        self::assertSame(['x', 'y'], $right->initInputs);
    }
}

/**
 * @internal
 * @extends ArchCondition<string>
 */
final class RecordingCondition extends ArchCondition
{
    /** @var list<string> */
    public array $initInputs = [];

    /**
     * @param list<string> $violateOn
     */
    public function __construct(
        string $description,
        private readonly array $violateOn,
    ) {
        parent::__construct($description);
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        foreach ($allObjectsToTest as $item) {
            $this->initInputs[] = $item;
        }
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        if (in_array($item, $this->violateOn, true)) {
            $events->add(SimpleConditionEvent::violated($item, $this->getDescription() . ' failed'));
        } else {
            $events->add(SimpleConditionEvent::satisfied($item, $this->getDescription() . ' passed'));
        }
    }
}
