<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConditionEvents::class)]
final class ConditionEventsTest extends TestCase
{
    public function test_collects_and_partitions_events(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::satisfied('a', 'a passed'));
        $events->add(SimpleConditionEvent::violated('b', 'b failed'));
        $events->add(SimpleConditionEvent::violated('c', 'c failed'));

        self::assertCount(1, $events->getAllowed());
        self::assertCount(2, $events->getViolating());
        self::assertCount(3, $events->getEvents());
        self::assertTrue($events->containViolation());
    }

    public function test_empty(): void
    {
        $events = new ConditionEvents();
        self::assertTrue($events->isEmpty());
        self::assertFalse($events->containViolation());
    }
}
