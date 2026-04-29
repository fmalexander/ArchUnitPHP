<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpHook;
use ArchUnitPhp\Core\Domain\PhpHookKind;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpProperty::class)]
#[CoversClass(PhpHook::class)]
final class PhpPropertyTest extends TestCase
{
    public function test_typed_property(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'name',
            $owner,
            PhpVisibility::PRIVATE,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 5),
            PhpPrimitiveType::STRING,
            true,
            "''",
            false,
        );

        self::assertSame('name', $prop->getName());
        self::assertSame(PhpPrimitiveType::STRING, $prop->getType());
        self::assertTrue($prop->hasDefault());
        self::assertSame("''", $prop->getDefaultLiteral());
        self::assertFalse($prop->isPromoted());
        self::assertFalse($prop->isReadonly());
    }

    public function test_readonly_property(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'id',
            $owner,
            PhpVisibility::PUBLIC,
            [PhpModifier::READONLY],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            new PhpClassType('UuidInterface'),
            false,
            null,
            false,
        );

        self::assertTrue($prop->isReadonly());
    }

    public function test_promoted_property(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'value',
            $owner,
            PhpVisibility::PUBLIC,
            [PhpModifier::READONLY],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::INT,
            false,
            null,
            true, // promoted
        );

        self::assertTrue($prop->isPromoted());
        self::assertTrue($prop->isReadonly());
    }

    public function test_property_hooks(): void
    {
        $owner = $this->makeOwner();
        $getHook = new PhpHook(PhpHookKind::GET, new SourceCodeLocation('/Foo.php', 5));
        $setHook = new PhpHook(PhpHookKind::SET, new SourceCodeLocation('/Foo.php', 6));

        $prop = new PhpProperty(
            'fullName',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::STRING,
            false,
            null,
            false,
            [$getHook, $setHook],
        );

        self::assertSame([$getHook, $setHook], $prop->getHooks());
        self::assertSame($getHook, $prop->getReadHook());
        self::assertSame($setHook, $prop->getWriteHook());
    }

    public function test_no_hooks(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'name',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::STRING,
            false,
            null,
            false,
        );

        self::assertSame([], $prop->getHooks());
        self::assertNull($prop->getReadHook());
        self::assertNull($prop->getWriteHook());
    }

    public function test_static_property(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'instances',
            $owner,
            PhpVisibility::PUBLIC,
            [PhpModifier::STATIC],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::INT,
            true,
            '0',
            false,
        );

        self::assertTrue(in_array(PhpModifier::STATIC, $prop->getModifiers(), true));
        self::assertFalse($prop->isReadonly());
    }

    public function test_uninitialized_typed_property(): void
    {
        // PHP semantic: typed property without an initializer is "uninitialized".
        // The domain model captures this via `hasDefault === false`.
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'lazyService',
            $owner,
            PhpVisibility::PRIVATE,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            new PhpClassType('App\\Service'),
            hasDefault: false,
            defaultLiteral: null,
            isPromoted: false,
        );

        self::assertFalse($prop->hasDefault());
        self::assertNull($prop->getDefaultLiteral());
    }

    public function test_property_with_default_value(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'count',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::INT,
            hasDefault: true,
            defaultLiteral: '0',
            isPromoted: false,
        );

        self::assertTrue($prop->hasDefault());
        self::assertSame('0', $prop->getDefaultLiteral());
    }

    public function test_asymmetric_visibility(): void
    {
        $owner = $this->makeOwner();
        $prop = new PhpProperty(
            'computed',
            $owner,
            PhpVisibility::PUBLIC, // read
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            PhpPrimitiveType::INT,
            false,
            null,
            false,
            [],
            PhpVisibility::PRIVATE, // write
        );

        self::assertSame(PhpVisibility::PUBLIC, $prop->getReadVisibility());
        self::assertSame(PhpVisibility::PRIVATE, $prop->getWriteVisibility());
        self::assertSame(PhpVisibility::PUBLIC, $prop->getVisibility());
    }

    private function makeOwner(): PhpClass
    {
        return new PhpClass(
            'App\\Foo',
            [],
            [],
            new SourceCodeLocation('/Foo.php'),
            null,
            null,
            [],
            [],
        );
    }
}
