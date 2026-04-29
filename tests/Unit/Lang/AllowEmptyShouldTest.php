<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\AllowEmptyShould;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AllowEmptyShould::class)]
final class AllowEmptyShouldTest extends TestCase
{
    public function test_from_boolean_round_trip(): void
    {
        self::assertSame(AllowEmptyShould::ALLOW, AllowEmptyShould::fromBoolean(true));
        self::assertSame(AllowEmptyShould::DISALLOW, AllowEmptyShould::fromBoolean(false));
        self::assertTrue(AllowEmptyShould::ALLOW->isAllowed());
        self::assertFalse(AllowEmptyShould::DISALLOW->isAllowed());
    }
}
