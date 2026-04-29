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
        self::assertSame('Foo\\Bar', $type->getName());
        self::assertSame(['Foo\\Bar'], $type->getErasure());
        self::assertSame(['Foo\\Bar'], $type->getAllInvolvedRawTypes());
        self::assertSame('\\Foo\\Bar', (string) $type);
        self::assertFalse($type->isNullable());
    }

    public function test_class_type_normalizes_leading_backslash(): void
    {
        // Constructor accepts either form; canonical FQCN drops the leading
        // backslash. `__toString()` adds it back for source-text round-trip.
        $type = new PhpClassType('\\Foo\\Bar');
        self::assertSame('Foo\\Bar', $type->getName());
        self::assertSame(['Foo\\Bar'], $type->getErasure());
        self::assertSame(['Foo\\Bar'], $type->getAllInvolvedRawTypes());
        self::assertSame('\\Foo\\Bar', (string) $type);
    }

    public function test_get_all_involved_raw_types_recurses_into_composites(): void
    {
        $foo = new PhpClassType('App\\Foo');
        $bar = new PhpClassType('App\\Bar');
        $baz = new PhpClassType('App\\Baz');

        $union = new PhpUnionType([$foo, $bar]);
        self::assertSame(['App\\Foo', 'App\\Bar'], $union->getAllInvolvedRawTypes());

        $intersection = new PhpIntersectionType([$foo, $bar]);
        self::assertSame(['App\\Foo', 'App\\Bar'], $intersection->getAllInvolvedRawTypes());

        $nullable = new PhpNullableType($foo);
        self::assertSame(['App\\Foo'], $nullable->getAllInvolvedRawTypes());

        // Nested: ?(Foo|Bar)
        $nested = new PhpNullableType(new PhpUnionType([$foo, $bar]));
        self::assertSame(['App\\Foo', 'App\\Bar'], $nested->getAllInvolvedRawTypes());

        // Mixed with primitives — primitives erase to nothing.
        $mixed = new PhpUnionType([$foo, PhpPrimitiveType::INT, $baz]);
        self::assertSame(['App\\Foo', 'App\\Baz'], $mixed->getAllInvolvedRawTypes());
    }

    public function test_primitive_type_full_set(): void
    {
        // The full set of PhpPrimitiveType cases — every case round-trips its
        // name and produces an empty erasure.
        $expected = [
            'int', 'float', 'string', 'bool', 'true', 'false',
            'array', 'object', 'callable', 'iterable',
            'null', 'void', 'never', 'mixed',
        ];
        $actual = array_map(static fn (PhpPrimitiveType $p): string => $p->getName(), PhpPrimitiveType::cases());
        sort($actual);
        sort($expected);
        self::assertSame($expected, $actual);

        foreach (PhpPrimitiveType::cases() as $primitive) {
            self::assertSame([], $primitive->getErasure(), $primitive->getName() . ' must erase to []');
        }

        // Only `null` and `mixed` are nullable.
        self::assertTrue(PhpPrimitiveType::NULL->isNullable());
        self::assertTrue(PhpPrimitiveType::MIXED->isNullable());
        foreach (PhpPrimitiveType::cases() as $primitive) {
            if ($primitive === PhpPrimitiveType::NULL || $primitive === PhpPrimitiveType::MIXED) {
                continue;
            }
            self::assertFalse($primitive->isNullable(), $primitive->getName() . ' must not be nullable');
        }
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
