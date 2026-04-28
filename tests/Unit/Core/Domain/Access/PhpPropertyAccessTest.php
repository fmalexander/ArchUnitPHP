<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\PhpPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpStaticPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\Target\PhpPropertyTarget;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Mirrors `JavaFieldAccessTest`. Java's `equals_should_be_identity_equals`
 * survives unchanged in PHP (every `PhpAccess` instance is a fresh object;
 * we don't override `==` or `===`). Java tests around generics and array
 * component types are dropped — PHP has neither.
 */
#[CoversClass(PhpPropertyAccess::class)]
#[CoversClass(PhpStaticPropertyAccess::class)]
final class PhpPropertyAccessTest extends TestCase
{
    public function test_property_access_has_same_name_as_target(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('value', null, 'X\\Y', 'X\\Y::$value', null);

        $access = new PhpPropertyAccess(
            $owner,
            $origin,
            $target,
            PhpAccessKind::PROPERTY_READ,
            new SourceCodeLocation('/A.php', 1),
        );

        self::assertSame('value', $access->getName());
        self::assertSame($target->getName(), $access->getName());
    }

    public function test_two_distinct_property_access_instances_are_not_identity_equal(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('value', null, 'X\\Y', 'X\\Y::$value', null);

        $a = new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_READ, new SourceCodeLocation('/A.php', 1));
        $b = new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_READ, new SourceCodeLocation('/A.php', 1));

        self::assertNotSame($a, $b);
        self::assertSame($a, $a);
    }

    public function test_static_property_access_distinguishes_read_and_write(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('counter', null, 'X\\Y', 'X\\Y::$counter', null);

        $read = new PhpStaticPropertyAccess($owner, $origin, $target, PhpAccessKind::STATIC_PROPERTY_READ, new SourceCodeLocation('/A.php', 1));
        $write = new PhpStaticPropertyAccess($owner, $origin, $target, PhpAccessKind::STATIC_PROPERTY_WRITE, new SourceCodeLocation('/A.php', 2));

        self::assertTrue($read->isRead());
        self::assertFalse($read->isWrite());
        self::assertTrue($write->isWrite());
        self::assertFalse($write->isRead());
    }

    public function test_property_access_kind_round_trip(): void
    {
        $owner = $this->makeOwner();
        $origin = $this->makeMethod($owner, 'caller');
        $target = new PhpPropertyTarget('value', null, 'X\\Y', 'X\\Y::$value', null);

        $write = new PhpPropertyAccess($owner, $origin, $target, PhpAccessKind::PROPERTY_WRITE, new SourceCodeLocation('/A.php', 1));
        self::assertSame(PhpAccessKind::PROPERTY_WRITE, $write->getKind());
        self::assertTrue($write->getKind()->isWrite());
    }

    private function makeOwner(): PhpClass
    {
        return new PhpClass(
            'App\\Foo',
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            null,
            null,
            [],
            [],
        );
    }

    private function makeMethod(PhpClass $owner, string $name): PhpMethod
    {
        return new PhpMethod(
            $name,
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 5),
            [],
            PhpPrimitiveType::VOID,
        );
    }
}
