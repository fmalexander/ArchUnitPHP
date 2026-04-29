<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\SimpleConditionEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SimpleConditionEvent::class)]
final class SimpleConditionEventTest extends TestCase
{
    public function test_violated_factory(): void
    {
        $event = SimpleConditionEvent::violated('obj', 'thing went wrong');

        self::assertTrue($event->isViolation());
        self::assertSame(['thing went wrong'], $event->getDescriptionLines());
        self::assertSame(['obj'], $event->getCorrespondingObjects());
    }

    public function test_satisfied_factory(): void
    {
        $event = SimpleConditionEvent::satisfied('obj', 'all good');

        self::assertFalse($event->isViolation());
        self::assertSame(['all good'], $event->getDescriptionLines());
    }

    public function test_invert_swaps_violation_sense(): void
    {
        $original = SimpleConditionEvent::violated('obj', 'msg');
        $inverted = $original->invert();

        self::assertTrue($original->isViolation());
        self::assertFalse($inverted->isViolation());
        self::assertSame($original->getDescriptionLines(), $inverted->getDescriptionLines());
    }

    public function test_violated_many_carries_multiple_objects(): void
    {
        $event = SimpleConditionEvent::violatedMany(['a', 'b', 'c'], 'three of them');
        self::assertSame(['a', 'b', 'c'], $event->getCorrespondingObjects());
    }
}
