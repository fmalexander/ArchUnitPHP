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

    public function test_repeatable_attribute_matches_when_applied_multiple_times(): void
    {
        // PHP `#[Attribute(Attribute::IS_REPEATABLE)]` allows the same attribute
        // to be applied more than once. `isAnnotatedWith` matches if any
        // occurrence is present; `getAttributesOfType` returns all of them.
        $first = new PhpAttribute(
            'My\\Tag',
            ['name' => "'a'"],
            new SourceCodeLocation('/file.php', 1),
        );
        $second = new PhpAttribute(
            'My\\Tag',
            ['name' => "'b'"],
            new SourceCodeLocation('/file.php', 2),
        );
        $class = $this->makeClass('Foo', [], [$first, $second]);

        self::assertTrue($class->isAnnotatedWith('My\\Tag'));
        self::assertSame([$first, $second], $class->getAttributesOfType('My\\Tag'));
    }

    public function test_meta_annotation_walks_attributes_of_attributes(): void
    {
        // `Foo` has `#[Tag]`. `Tag` (the class) is itself decorated with
        // `#[Marker]`. Then `Foo->isMetaAnnotatedWith(Marker::class) === true`.
        $markerLocation = new SourceCodeLocation('/Marker.php', 1);
        $tagLocation = new SourceCodeLocation('/Tag.php', 1);
        $fooLocation = new SourceCodeLocation('/Foo.php', 1);

        $tagAttribute = new PhpAttribute('My\\Marker', [], $markerLocation);
        $tagClass = new PhpClass('My\\Tag', [], [$tagAttribute], $tagLocation, null, null, [], []);
        $markerClass = new PhpClass('My\\Marker', [], [], $markerLocation, null, null, [], []);

        $fooAttribute = new PhpAttribute('My\\Tag', [], $tagLocation);
        $fooClass = new PhpClass('App\\Foo', [], [$fooAttribute], $fooLocation, null, null, [], []);

        $registry = new \ArchUnitPhp\Core\Domain\PhpClasses([$fooClass, $tagClass, $markerClass]);
        $fooClass->_bindRegistry($registry);
        $tagClass->_bindRegistry($registry);
        $markerClass->_bindRegistry($registry);

        self::assertTrue($fooClass->isMetaAnnotatedWith('My\\Marker'));
        self::assertTrue($fooClass->isMetaAnnotatedWith('My\\Tag'));    // direct, also counts
        self::assertFalse($fooClass->isMetaAnnotatedWith('My\\Other'));
    }

    public function test_meta_annotation_handles_cycles(): void
    {
        // `#[A] class B {}` and `#[B] class A {}` — the walker must not loop.
        $a = new PhpClass('My\\A', [], [], new SourceCodeLocation('/A.php', 1), null, null, [], []);
        $b = new PhpClass('My\\B', [], [], new SourceCodeLocation('/B.php', 1), null, null, [], []);

        // Bind via reflection isn't necessary; we mutate by reconstructing.
        $aWithB = new PhpClass('My\\A', [], [new PhpAttribute('My\\B', [], new SourceCodeLocation('/A.php', 1))], new SourceCodeLocation('/A.php', 1), null, null, [], []);
        $bWithA = new PhpClass('My\\B', [], [new PhpAttribute('My\\A', [], new SourceCodeLocation('/B.php', 1))], new SourceCodeLocation('/B.php', 1), null, null, [], []);

        $registry = new \ArchUnitPhp\Core\Domain\PhpClasses([$aWithB, $bWithA]);
        $aWithB->_bindRegistry($registry);
        $bWithA->_bindRegistry($registry);

        self::assertTrue($aWithB->isMetaAnnotatedWith('My\\B'));   // direct
        self::assertFalse($aWithB->isMetaAnnotatedWith('My\\Z')); // walker terminates
    }

    public function test_meta_annotation_returns_false_when_registry_unbound(): void
    {
        // Standalone class instance (not connected to a PhpClasses) — no walk possible.
        $attr = new PhpAttribute('My\\Tag', [], new SourceCodeLocation('/Foo.php', 1));
        $class = $this->makeClass('App\\Foo', [], [$attr]);

        self::assertFalse($class->isMetaAnnotatedWith('My\\Marker'));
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

    public function test_get_all_subclasses_walks_transitively(): void
    {
        $base = $this->makeClass('App\\Base');
        $child = new PhpClass('App\\Child', [], [], new SourceCodeLocation('/Child.php'), null, $base, [], [], 'App\\Base');
        $grandchild = new PhpClass('App\\Grand', [], [], new SourceCodeLocation('/Grand.php'), null, $child, [], [], 'App\\Child');
        $base->_bindSubclasses([$child]);
        $child->_bindSubclasses([$grandchild]);

        $names = array_map(static fn ($c) => $c->getFullName(), $base->getAllSubclasses());
        sort($names);
        self::assertSame(['App\\Child', 'App\\Grand'], $names);
    }

    public function test_get_class_hierarchy_starts_with_self(): void
    {
        $grandparent = $this->makeClass('App\\GP');
        $parent = new PhpClass('App\\P', [], [], new SourceCodeLocation('/P.php'), null, $grandparent, [], [], 'App\\GP');
        $child = new PhpClass('App\\C', [], [], new SourceCodeLocation('/C.php'), null, $parent, [], [], 'App\\P');

        $hierarchy = array_map(static fn ($c) => $c->getFullName(), $child->getClassHierarchy());
        self::assertSame(['App\\C', 'App\\P', 'App\\GP'], $hierarchy);
    }

    public function test_constructor_appears_in_methods_list(): void
    {
        $class = $this->makeClass('Foo');
        $ctor = $this->makeMethod($class, '__construct');
        $regular = $this->makeMethod($class, 'do');
        $class->_bindMembers([$ctor, $regular]);

        self::assertContains($ctor, $class->getMethods());
        self::assertContains($regular, $class->getMethods());
    }

    public function test_promoted_constructor_property_appears_in_properties(): void
    {
        $class = $this->makeClass('Foo');
        $promoted = new PhpProperty(
            'value',
            $class,
            PhpVisibility::PUBLIC,
            [],
            [],
            new SourceCodeLocation('/Foo.php', 1),
            new PhpClassType('App\\Service'),
            hasDefault: false,
            defaultLiteral: null,
            isPromoted: true,
        );
        $class->_bindMembers([$promoted]);

        self::assertSame([$promoted], $class->getProperties());
        self::assertTrue($class->getProperties()[0]->isPromoted());
    }

    public function test_subclasses_listed_after_binding(): void
    {
        $parent = $this->makeClass('App\\Parent');
        $childA = new PhpClass('App\\ChildA', [], [], new SourceCodeLocation('/A.php'), null, $parent, [], [], 'App\\Parent');
        $childB = new PhpClass('App\\ChildB', [], [], new SourceCodeLocation('/B.php'), null, $parent, [], [], 'App\\Parent');
        $parent->_bindSubclasses([$childA, $childB]);

        self::assertSame([$childA, $childB], $parent->getSubclasses());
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
