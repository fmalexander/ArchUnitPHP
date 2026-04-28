<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\Access\PhpInheritance;
use ArchUnitPhp\Core\Domain\Access\PhpMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpTraitUse;
use ArchUnitPhp\Core\Domain\Access\Target\PhpClassTarget;
use ArchUnitPhp\Core\Domain\Access\Target\PhpMethodTarget;
use ArchUnitPhp\Core\Domain\Dependency;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Dependency::class)]
final class DependencyTest extends TestCase
{
    public function test_dependency_from_method_call(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $caller = $this->makeMethod($foo, 'caller');
        $foo->_bindMembers([$caller]);

        $target = new PhpMethodTarget('callee', $bar, 'App\\Bar', 'App\\Bar::callee()', null);
        $access = new PhpMethodCall($foo, $caller, $target, new SourceCodeLocation('/Foo.php', 7));

        $dep = Dependency::tryCreateFromAccess($access);
        self::assertNotNull($dep);
        self::assertSame($foo, $dep->getOriginClass());
        self::assertSame($bar, $dep->getTargetClass());
        self::assertStringContainsString('Method <App\\Foo::caller', $dep->getDescription());
        self::assertStringContainsString('calls method', $dep->getDescription());
        self::assertStringContainsString('<App\\Bar::callee()>', $dep->getDescription());
        self::assertStringContainsString('(/Foo.php:7)', $dep->getDescription());
    }

    public function test_self_reference_returns_null(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $caller = $this->makeMethod($foo, 'caller');
        $foo->_bindMembers([$caller]);

        $target = new PhpMethodTarget('helper', $foo, 'App\\Foo', 'App\\Foo::helper()', null);
        $access = new PhpMethodCall($foo, $caller, $target, new SourceCodeLocation('/Foo.php', 7));

        self::assertNull(Dependency::tryCreateFromAccess($access));
    }

    public function test_unresolved_target_returns_null(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $caller = $this->makeMethod($foo, 'caller');
        $foo->_bindMembers([$caller]);

        $target = new PhpMethodTarget('m', null, 'External\\Bar', 'External\\Bar::m()', null);
        $access = new PhpMethodCall($foo, $caller, $target, new SourceCodeLocation('/Foo.php', 7));

        self::assertNull(Dependency::tryCreateFromAccess($access));
    }

    public function test_inheritance_dependency_uses_extends_or_implements(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $target = new PhpClassTarget($bar, 'App\\Bar');

        $extends = new PhpInheritance($foo, $target, new SourceCodeLocation('/Foo.php', 1), isImplements: false);
        $depExtends = Dependency::tryCreateFromAccess($extends);
        self::assertNotNull($depExtends);
        self::assertStringContainsString('extends', $depExtends->getDescription());

        $implements = new PhpInheritance($foo, $target, new SourceCodeLocation('/Foo.php', 1), isImplements: true);
        $depImpl = Dependency::tryCreateFromAccess($implements);
        self::assertNotNull($depImpl);
        self::assertStringContainsString('implements', $depImpl->getDescription());
    }

    public function test_trait_use_dependency(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $tr = $this->makeClass('App\\T');
        $target = new PhpClassTarget($tr, 'App\\T');
        $access = new PhpTraitUse($foo, $target, new SourceCodeLocation('/Foo.php', 1));

        $dep = Dependency::tryCreateFromAccess($access);
        self::assertNotNull($dep);
        self::assertStringContainsString('uses trait', $dep->getDescription());
    }

    public function test_constructor_self_dependency_throws(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $this->expectException(\InvalidArgumentException::class);
        new Dependency($foo, $foo, 'self', new SourceCodeLocation('/Foo.php', 1));
    }

    public function test_member_type_dependency_factory(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $dep = Dependency::tryCreateFromMemberType(
            $foo,
            $bar,
            'has return type',
            'App\\Foo::method()',
            new SourceCodeLocation('/Foo.php', 12),
        );
        self::assertNotNull($dep);
        self::assertSame($foo, $dep->getOriginClass());
        self::assertSame($bar, $dep->getTargetClass());
        self::assertStringContainsString('has return type', $dep->getDescription());
    }

    public function test_member_type_dependency_self_returns_null(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $dep = Dependency::tryCreateFromMemberType(
            $foo,
            $foo,
            'has return type',
            'App\\Foo::method()',
            new SourceCodeLocation('/Foo.php', 12),
        );
        self::assertNull($dep);
    }

    private function makeClass(string $fqcn): PhpClass
    {
        return new PhpClass(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/file.php', 1),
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
