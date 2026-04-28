<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Type;

use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpIntersectionType;
use ArchUnitPhp\Core\Domain\Type\PhpNullableType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Domain\Type\PhpSelfType;
use ArchUnitPhp\Core\Domain\Type\PhpUnionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpClassType::class)]
#[CoversClass(PhpPrimitiveType::class)]
#[CoversClass(PhpSelfType::class)]
final class PhpTypeTest extends TestCase
{
    public function test_primitive_type_basics(): void
    {
        self::assertSame('int', PhpPrimitiveType::INT->getName());
        self::assertSame([], PhpPrimitiveType::INT->getErasure());
        self::assertFalse(PhpPrimitiveType::INT->isNullable());
        self::assertTrue(PhpPrimitiveType::NULL->isNullable());
        self::assertTrue(PhpPrimitiveType::MIXED->isNullable());
        self::assertFalse(PhpPrimitiveType::VOID->isNullable());
    }

    public function test_class_type_carries_fqcn_and_erasure(): void
    {
        $type = new PhpClassType('Foo\\Bar');
        self::assertSame('\\Foo\\Bar', $type->getName());
        self::assertSame(['Foo\\Bar'], $type->getErasure());
        self::assertFalse($type->isNullable());
    }

    public function test_class_type_strips_leading_backslash(): void
    {
        $type = new PhpClassType('\\Foo\\Bar');
        self::assertSame('\\Foo\\Bar', $type->getName());
        self::assertSame(['\\Foo\\Bar'], $type->getErasure());
    }

    public function test_self_type_does_not_resolve_to_a_class(): void
    {
        self::assertSame('self', PhpSelfType::SELF->getName());
        self::assertSame('static', PhpSelfType::STATIC_->getName());
        self::assertSame('parent', PhpSelfType::PARENT->getName());
        self::assertSame([], PhpSelfType::SELF->getErasure());
        self::assertFalse(PhpSelfType::STATIC_->isNullable());
    }
}
