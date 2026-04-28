<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpAttribute;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassKind;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\PhpVisibility;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use ArchUnitPhp\Core\Domain\Type\PhpClassType;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpClass::class)]
final class PhpClassTest extends TestCase
{
    public function test_basic_class_introspection(): void
    {
        $class = $this->makeClass('Foo\\Bar\\Baz');

        self::assertSame('Foo\\Bar\\Baz', $class->getFullName());
        self::assertSame('Baz', $class->getSimpleName());
        self::assertSame('Baz', $class->getName());
        self::assertSame('Foo\\Bar', $class->getNamespace()->getName());
        self::assertSame(PhpClassKind::CLASS_, $class->getKind());
        self::assertFalse($class->isAnonymous());
    }

    public function test_anonymous_class_detection(): void
    {
        $class = $this->makeClass('class@anonymous\\path\\to\\file.php:42');
        self::assertTrue($class->isAnonymous());
    }

    public function test_modifiers(): void
    {
        $class = $this->makeClass('Foo', [PhpModifier::FINAL]);

        self::assertTrue($class->isFinal());
        self::assertFalse($class->isAbstract());
        self::assertFalse($class->isReadonly());
    }

    public function test_readonly_class(): void
    {
        $class = $this->makeClass('Foo', [PhpModifier::READONLY]);
        self::assertTrue($class->isReadonly());
    }

    public function test_get_method_throws_when_missing(): void
    {
        $class = $this->makeClass('Foo');
        $class->_bindMembers([]);

        $this->expectException(\OutOfBoundsException::class);
        $class->getMethod('nope');
    }

    public function test_try_get_method_returns_null_when_missing(): void
    {
        $class = $this->makeClass('Foo');
        $class->_bindMembers([]);

        self::assertNull($class->tryGetMethod('nope'));
    }

    public function test_methods_separated_from_properties(): void
    {
        $class = $this->makeClass('Foo');
        $method = $this->makeMethod($class, 'doStuff');
        $property = $this->makeProperty($class, 'x');
        $class->_bindMembers([$method, $property]);

        self::assertCount(1, $class->getMethods());
        self::assertCount(1, $class->getProperties());
        self::assertSame($method, $class->getMethod('doStuff'));
        self::assertSame($property, $class->tryGetProperty('x'));
    }

    public function test_constructor_lookup(): void
    {
        $class = $this->makeClass('Foo');
        $ctor = $this->makeMethod($class, '__construct');
        $other = $this->makeMethod($class, 'doStuff');
        $class->_bindMembers([$other, $ctor]);

        self::assertSame($ctor, $class->getConstructor());
        self::assertTrue($ctor->isConstructor());
        self::assertFalse($other->isConstructor());
    }

    public function test_attributes(): void
    {
        $attr = new PhpAttribute(
            'My\\Deprecated',
            ['reason' => "'use Foo'"],
            new SourceCodeLocation('/file.php', 1),
        );
        $class = $this->makeClass('Foo', [], [$attr]);

        self::assertSame([$attr], $class->getAttributes());
        self::assertTrue($class->isAnnotatedWith('My\\Deprecated'));
        self::assertFalse($class->isAnnotatedWith('Other'));
        self::assertSame([$attr], $class->getAttributesOfType('My\\Deprecated'));
        self::assertSame([], $class->getAttributesOfType('Other'));
    }

    public function test_inheritance_data(): void
    {
        $parent = $this->makeClass('App\\Parent');
        $iface = new PhpInterface(
            'App\\Foo',
            [],
            [],
            new SourceCodeLocation('/Foo.php'),
            null,
            [],
        );
        $trait = new PhpTrait(
            'App\\T',
            [],
            [],
            new SourceCodeLocation('/T.php'),
            null,
            [],
        );

        $child = new PhpClass(
            'App\\Child',
            [],
            [],
            new SourceCodeLocation('/Child.php'),
            null,
            $parent,
            [$iface],
            [$trait],
        );

        self::assertSame($parent, $child->getSuperclass());
        self::assertSame([$iface], $child->getInterfaces());
        self::assertSame([$trait], $child->getTraits());
    }

    public function test_bind_members_rejects_double_binding(): void
    {
        $class = $this->makeClass('Foo');
        $class->_bindMembers([]);

        $this->expectException(\LogicException::class);
        $class->_bindMembers([]);
    }

    public function test_bind_members_rejects_foreign_owner(): void
    {
        $class = $this->makeClass('Foo');
        $other = $this->makeClass('Other');
        $foreignMethod = $this->makeMethod($other, 'whatever');

        $this->expectException(\LogicException::class);
        $class->_bindMembers([$foreignMethod]);
    }

    public function test_subclasses_default_empty_until_bound(): void
    {
        $class = $this->makeClass('Foo');
        self::assertSame([], $class->getSubclasses());

        $sub = $this->makeClass('Bar');
        $class->_bindSubclasses([$sub]);
        self::assertSame([$sub], $class->getSubclasses());
    }

    /**
     * @param list<PhpModifier> $modifiers
     * @param list<PhpAttribute> $attributes
     */
    private function makeClass(string $fqcn, array $modifiers = [], array $attributes = []): PhpClass
    {
        return new PhpClass(
            $fqcn,
            $modifiers,
            $attributes,
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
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
            new SourceCodeLocation('/some.php', 1),
            [],
            PhpPrimitiveType::VOID,
        );
    }

    private function makeProperty(PhpClass $owner, string $name): PhpProperty
    {
        return new PhpProperty(
            $name,
            $owner,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/some.php', 1),
            new PhpClassType('Foo'),
            false,
            null,
            false,
        );
    }
}
