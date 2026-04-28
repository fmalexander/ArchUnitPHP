<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Type;

use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpIntersectionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpIntersectionType::class)]
final class PhpIntersectionTypeTest extends TestCase
{
    public function test_simple_intersection(): void
    {
        $type = new PhpIntersectionType([new PhpClassType('Foo'), new PhpClassType('Stringable')]);

        self::assertSame('\\Foo&\\Stringable', $type->getName());
        self::assertSame(['Foo', 'Stringable'], $type->getErasure());
        self::assertFalse($type->isNullable());
    }

    public function test_intersection_flattens_nested(): void
    {
        $inner = new PhpIntersectionType([new PhpClassType('A'), new PhpClassType('B')]);
        $outer = new PhpIntersectionType([$inner, new PhpClassType('C')]);

        self::assertCount(3, $outer->getMembers());
        self::assertSame('\\A&\\B&\\C', $outer->getName());
    }

    public function test_single_member_intersection_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PhpIntersectionType([new PhpClassType('Foo')]);
    }
}
