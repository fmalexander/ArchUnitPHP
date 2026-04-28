<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Type;

use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpNullableType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpNullableType::class)]
final class PhpNullableTypeTest extends TestCase
{
    public function test_simple_nullable(): void
    {
        $type = new PhpNullableType(new PhpClassType('Foo'));

        self::assertSame('?\\Foo', $type->getName());
        self::assertSame(['Foo'], $type->getErasure());
        self::assertTrue($type->isNullable());
    }

    public function test_nullable_preserves_distinct_syntactic_form_from_union_with_null(): void
    {
        // ?Foo and Foo|null are runtime-equivalent but syntactically distinct.
        // The domain model preserves the distinction in `getName()`.
        $nullable = new PhpNullableType(new PhpClassType('Foo'));
        self::assertSame('?\\Foo', $nullable->getName());
    }

    public function test_double_nullable_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PhpNullableType(new PhpNullableType(new PhpClassType('Foo')));
    }

    public function test_nullable_of_null_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PhpNullableType(PhpPrimitiveType::NULL);
    }
}
