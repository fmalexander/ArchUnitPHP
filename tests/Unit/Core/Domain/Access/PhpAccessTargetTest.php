<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain\Access;

use ArchUnitPhp\Core\Domain\Access\Target\PhpClassTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpConstantTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpMethodTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpPropertyTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpUnresolvedTarget;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpMethodTarget::class)]
#[CoversClass(PhpPropertyTarget::class)]
#[CoversClass(PhpConstantTarget::class)]
#[CoversClass(PhpClassTarget::class)]
#[CoversClass(PhpUnresolvedTarget::class)]
final class PhpAccessTargetTest extends TestCase
{
    public function test_method_target_in_imported_set_resolves_member(): void
    {
        $owner = $this->makeClass();
        $method = $this->makeMethod($owner, 'caller');
        $owner->_bindMembers([$method]);

        $target = new PhpMethodTarget(
            'caller',
            $owner,
            'App\\Foo',
            'App\\Foo::caller()',
            $method,
        );

        self::assertSame($method, $target->resolveMember());
        self::assertSame($method, $target->resolveMethod());
        self::assertFalse($target->isUnresolved());
        self::assertSame('caller', $target->getName());
        self::assertSame('App\\Foo', $target->getOwnerFqcn());
        self::assertSame('App\\Foo::caller()', $target->getFullName());
        self::assertSame($owner, $target->getOwner());
    }

    public function test_method_target_outside_imported_set_returns_null_owner(): void
    {
        $target = new PhpMethodTarget(
            'm',
            null,
            'External\\Foo',
            'External\\Foo::m()',
            null,
        );

        self::assertNull($target->getOwner());
        self::assertNull($target->resolveMember());
        self::assertFalse($target->isUnresolved());
    }

    public function test_method_target_resolveMember_returns_null_for_genuine_miss(): void
    {
        // Owner is in imported set, but the named method doesn't exist.
        $owner = $this->makeClass();
        $owner->_bindMembers([]);

        $target = new PhpMethodTarget('typoMethod', $owner, 'App\\Foo', 'App\\Foo::typoMethod()', null);
        self::assertSame($owner, $target->getOwner());
        self::assertNull($target->resolveMember());
    }

    public function test_property_target(): void
    {
        $owner = $this->makeClass();
        $property = new PhpProperty(
            'p',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 5),
            PhpPrimitiveType::STRING,
            false,
            null,
            false,
        );
        $owner->_bindMembers([$property]);

        $target = new PhpPropertyTarget('p', $owner, 'App\\Foo', 'App\\Foo::$p', $property);
        self::assertSame($property, $target->resolveMember());
        self::assertSame($property, $target->resolveProperty());
    }

    public function test_class_target_uses_fqcn_for_name_and_full_name(): void
    {
        $target = new PhpClassTarget(null, 'External\\Foo');
        self::assertSame('External\\Foo', $target->getName());
        self::assertSame('External\\Foo', $target->getFullName());
        self::assertSame('External\\Foo', $target->getOwnerFqcn());
        self::assertNull($target->getOwner());
        self::assertNull($target->resolveMember());
    }

    public function test_unresolved_target_preserves_receiver_expression(): void
    {
        $target = new PhpUnresolvedTarget('m', '$x', wasDynamic: false);
        self::assertTrue($target->isUnresolved());
        self::assertNull($target->getOwner());
        self::assertSame('m', $target->getName());
        self::assertSame('$x', $target->getReceiverExpression());
        self::assertSame('$x::m', $target->getFullName());
        self::assertFalse($target->wasDynamic());
    }

    public function test_unresolved_target_dynamic_flag(): void
    {
        $target = new PhpUnresolvedTarget('', '$obj', wasDynamic: true);
        self::assertTrue($target->wasDynamic());
    }

    public function test_unresolved_target_handles_null_receiver(): void
    {
        $target = new PhpUnresolvedTarget('m', null);
        self::assertSame('m', $target->getFullName());
        self::assertNull($target->getReceiverExpression());
    }

    public function test_constant_target_resolves_constant(): void
    {
        $owner = $this->makeClass();
        $constant = new PhpConstant(
            'C',
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 5),
            PhpPrimitiveType::STRING,
            "'value'",
        );
        $owner->_bindMembers([$constant]);

        $target = new PhpConstantTarget('C', $owner, 'App\\Foo', 'App\\Foo::C', $constant);
        self::assertSame($constant, $target->resolveMember());
        self::assertSame($constant, $target->resolveConstant());
        self::assertFalse($target->isUnresolved());
        self::assertSame('App\\Foo', $target->getOwnerFqcn());
    }

    public function test_constant_target_with_external_owner_returns_null(): void
    {
        $target = new PhpConstantTarget('C', null, 'External\\Foo', 'External\\Foo::C', null);
        self::assertNull($target->resolveMember());
        self::assertNull($target->resolveConstant());
        self::assertNull($target->getOwner());
    }

    public function test_targets_default_description_uses_full_name(): void
    {
        $target = new PhpMethodTarget('m', null, 'X\\Y', 'X\\Y::m()', null);
        self::assertSame('<X\\Y::m()>', $target->getDescription());
    }

    private function makeClass(): PhpClass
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
