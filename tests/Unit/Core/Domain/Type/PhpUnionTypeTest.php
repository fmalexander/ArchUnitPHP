<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Type;

use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpIntersectionType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Domain\Type\PhpUnionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpUnionType::class)]
final class PhpUnionTypeTest extends TestCase
{
    public function test_simple_union(): void
    {
        $type = new PhpUnionType([PhpPrimitiveType::INT, PhpPrimitiveType::STRING]);

        self::assertSame('int|string', $type->getName());
        self::assertSame([], $type->getErasure());
        self::assertFalse($type->isNullable());
    }

    public function test_union_with_class_types(): void
    {
        $type = new PhpUnionType([new PhpClassType('Foo'), new PhpClassType('Bar')]);

        self::assertSame('\\Foo|\\Bar', $type->getName());
        self::assertSame(['Foo', 'Bar'], $type->getErasure());
    }

    public function test_union_with_null_member_is_nullable(): void
    {
        $type = new PhpUnionType([new PhpClassType('Foo'), PhpPrimitiveType::NULL]);

        self::assertSame('\\Foo|null', $type->getName());
        self::assertTrue($type->isNullable());
    }

    public function test_union_flattens_nested_unions(): void
    {
        $inner = new PhpUnionType([PhpPrimitiveType::INT, PhpPrimitiveType::STRING]);
        $outer = new PhpUnionType([$inner, PhpPrimitiveType::FLOAT]);

        self::assertCount(3, $outer->getMembers());
        self::assertSame('int|string|float', $outer->getName());
    }

    public function test_erasure_deduplicates_class_references(): void
    {
        $type = new PhpUnionType([new PhpClassType('Foo'), new PhpClassType('Foo'), new PhpClassType('Bar')]);

        self::assertSame(['Foo', 'Bar'], $type->getErasure());
    }

    public function test_single_member_union_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PhpUnionType([PhpPrimitiveType::INT]);
    }

    public function test_dnf_union_of_intersections(): void
    {
        // PHP 8.4 DNF: `(Countable&Stringable)|(Iterator&Stringable)`
        $left = new PhpIntersectionType([new PhpClassType('Countable'), new PhpClassType('Stringable')]);
        $right = new PhpIntersectionType([new PhpClassType('Iterator'), new PhpClassType('Stringable')]);
        $type = new PhpUnionType([$left, $right]);

        // Members preserve their PhpIntersectionType identity (only nested unions
        // are flattened, intersections are not).
        self::assertCount(2, $type->getMembers());
        self::assertInstanceOf(PhpIntersectionType::class, $type->getMembers()[0]);
        self::assertInstanceOf(PhpIntersectionType::class, $type->getMembers()[1]);
        self::assertSame('\\Countable&\\Stringable|\\Iterator&\\Stringable', $type->getName());
        // Erasure dedupes shared class members.
        self::assertSame(['Countable', 'Stringable', 'Iterator'], $type->getErasure());
    }

    public function test_dnf_union_with_intersection_and_null(): void
    {
        // `(A&B)|null` — common nullable-DNF shape.
        $intersection = new PhpIntersectionType([new PhpClassType('Countable'), new PhpClassType('Stringable')]);
        $type = new PhpUnionType([$intersection, PhpPrimitiveType::NULL]);

        self::assertTrue($type->isNullable());
        self::assertSame('\\Countable&\\Stringable|null', $type->getName());
    }
}
