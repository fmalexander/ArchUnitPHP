<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\Priority;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Priority::class)]
final class PriorityTest extends TestCase
{
    public function test_three_levels(): void
    {
        self::assertSame('HIGH', Priority::HIGH->asString());
        self::assertSame('MEDIUM', Priority::MEDIUM->asString());
        self::assertSame('LOW', Priority::LOW->asString());
        self::assertCount(3, Priority::cases());
    }
}
