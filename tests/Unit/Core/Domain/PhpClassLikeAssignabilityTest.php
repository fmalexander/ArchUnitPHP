<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpClassLike::class)]
#[CoversClass(PhpClass::class)]
#[CoversClass(PhpInterface::class)]
#[CoversClass(PhpTrait::class)]
#[CoversClass(PhpEnum::class)]
final class PhpClassLikeAssignabilityTest extends TestCase
{
    public function test_class_is_assignable_to_itself(): void
    {
        $foo = $this->makeClass('App\\Foo');
        self::assertTrue($foo->isAssignableTo('App\\Foo'));
        self::assertTrue($foo->isAssignableTo('\\App\\Foo'));
        self::assertTrue($foo->isAssignableFrom('App\\Foo'));
    }

    public function test_class_is_assignable_to_resolved_superclass(): void
    {
        $parent = $this->makeClass('App\\Parent');
        $child = $this->makeClass('App\\Child', $parent, [], [], 'App\\Parent', [], []);

        self::assertTrue($child->isAssignableTo('App\\Parent'));
        self::assertFalse($parent->isAssignableTo('App\\Child'));
    }

    public function test_class_is_assignable_to_external_superclass_via_name(): void
    {
        // External parent (\Throwable) is NOT in the imported set, so $superclass is null.
        // But the raw name is preserved via $superclassName.
        $custom = $this->makeClass('App\\CustomException', null, [], [], '\\Throwable', [], []);

        self::assertTrue($custom->isAssignableTo('Throwable'));
        self::assertTrue($custom->isAssignableTo('\\Throwable'));
        self::assertFalse($custom->isAssignableTo('Other'));
    }

    public function test_class_is_assignable_to_implemented_interface(): void
    {
        $iface = $this->makeInterface('App\\Greeter');
        $impl = $this->makeClass('App\\Polite', null, [$iface], [], null, ['App\\Greeter'], []);

        self::assertTrue($impl->isAssignableTo('App\\Greeter'));
    }

    public function test_class_is_assignable_to_external_interface_via_name(): void
    {
        $impl = $this->makeClass('App\\Stringy', null, [], [], null, ['Stringable'], []);

        self::assertTrue($impl->isAssignableTo('Stringable'));
        self::assertTrue($impl->isAssignableTo('\\Stringable'));
    }

    public function test_class_is_assignable_to_transitive_interface(): void
    {
        $base = $this->makeInterface('App\\Base');
        $derived = new PhpInterface(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$base],
            ['App\\Base'],
        );
        $impl = $this->makeClass('App\\Impl', null, [$derived], [], null, ['App\\Derived'], []);

        self::assertTrue($impl->isAssignableTo('App\\Derived'));
        self::assertTrue($impl->isAssignableTo('App\\Base'));
    }

    public function test_traits_are_not_supertypes(): void
    {
        $trait = $this->makeTrait('App\\Mixin');
        $user = $this->makeClass('App\\User', null, [], [$trait], null, [], ['App\\Mixin']);

        // Using a trait does NOT make the class assignable to it (PHP semantics).
        self::assertFalse($user->isAssignableTo('App\\Mixin'));
    }

    public function test_isAssignableFrom_walks_subclasses(): void
    {
        $parent = $this->makeClass('App\\Parent');
        $child = $this->makeClass('App\\Child', $parent, [], [], 'App\\Parent', [], []);
        $parent->_bindSubclasses([$child]);

        self::assertTrue($parent->isAssignableFrom('App\\Child'));
        self::assertTrue($parent->isAssignableFrom('App\\Parent'));
        self::assertFalse($parent->isAssignableFrom('App\\Other'));
    }

    public function test_isAssignableFrom_returns_self_only_until_subclasses_bound(): void
    {
        $parent = $this->makeClass('App\\Parent');
        // No _bindSubclasses() call — empty default.
        self::assertTrue($parent->isAssignableFrom('App\\Parent'));
        self::assertFalse($parent->isAssignableFrom('App\\Other'));
    }

    public function test_getAllSupertypeNames_includes_self_chain(): void
    {
        $iface = $this->makeInterface('App\\Iface');
        $parent = $this->makeClass('App\\Parent', null, [$iface], [], null, ['App\\Iface'], []);
        $child = $this->makeClass('App\\Child', $parent, [], [], 'App\\Parent', [], []);

        $names = $child->getAllSupertypeNames();
        self::assertContains('App\\Parent', $names);
        self::assertContains('App\\Iface', $names);
        self::assertNotContains('App\\Child', $names);
    }

    public function test_getAllSuperclasses_returns_chain(): void
    {
        $grandParent = $this->makeClass('App\\Grand');
        $parent = $this->makeClass('App\\Parent', $grandParent, [], [], 'App\\Grand', [], []);
        $child = $this->makeClass('App\\Child', $parent, [], [], 'App\\Parent', [], []);

        self::assertSame([$parent, $grandParent], $child->getAllSuperclasses());
    }

    public function test_getAllImplementedInterfaces_includes_transitive(): void
    {
        $base = $this->makeInterface('App\\Base');
        $derived = new PhpInterface(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$base],
            ['App\\Base'],
        );
        $impl = $this->makeClass('App\\Impl', null, [$derived], [], null, ['App\\Derived'], []);

        $all = $impl->getAllImplementedInterfaces();
        self::assertCount(2, $all);
        self::assertSame($derived, $all[0]);
        self::assertSame($base, $all[1]);
    }

    public function test_getAllImplementedInterfaces_dedupes_diamond(): void
    {
        // Diamond: I0 is extended by both I1 and I2; class implements both I1 and I2.
        // I0 must appear exactly once in the transitive list.
        $i0 = $this->makeInterface('App\\I0');
        $i1 = new PhpInterface(
            'App\\I1',
            [],
            [],
            new SourceCodeLocation('/I1.php'),
            null,
            [$i0],
            ['App\\I0'],
        );
        $i2 = new PhpInterface(
            'App\\I2',
            [],
            [],
            new SourceCodeLocation('/I2.php'),
            null,
            [$i0],
            ['App\\I0'],
        );
        $impl = $this->makeClass('App\\Impl', null, [$i1, $i2], [], null, ['App\\I1', 'App\\I2'], []);

        $all = $impl->getAllImplementedInterfaces();
        $names = array_map(static fn (PhpInterface $i): string => $i->getFullName(), $all);
        sort($names);
        self::assertCount(3, $all, 'I0 must be deduplicated despite reaching through both I1 and I2');
        self::assertSame(['App\\I0', 'App\\I1', 'App\\I2'], $names);
    }

    public function test_getSuperclassName_preserves_external_parent(): void
    {
        $custom = $this->makeClass('App\\Custom', null, [], [], '\\Throwable', [], []);
        self::assertSame('Throwable', $custom->getSuperclassName());
        self::assertNull($custom->getSuperclass());
    }

    public function test_getInterfaceNames_includes_external(): void
    {
        $foo = $this->makeInterface('App\\Foo');
        $impl = $this->makeClass('App\\Impl', null, [$foo], [], null, ['App\\Foo', 'Stringable'], []);

        self::assertSame(['App\\Foo', 'Stringable'], $impl->getInterfaceNames());
    }

    public function test_interface_isAssignableFrom_walks_implementors(): void
    {
        $iface = $this->makeInterface('App\\Renderable');
        $impl = $this->makeClass('App\\Box', null, [$iface], [], null, ['App\\Renderable'], []);
        $iface->_bindImplementors([$impl]);

        self::assertTrue($iface->isAssignableFrom('App\\Box'));
        self::assertTrue($iface->isAssignableFrom('App\\Renderable'));
        self::assertFalse($iface->isAssignableFrom('App\\Unrelated'));
    }

    public function test_interface_isAssignableFrom_walks_subinterfaces(): void
    {
        $base = $this->makeInterface('App\\Base');
        $sub = new PhpInterface('App\\Sub', [], [], new SourceCodeLocation('/Sub.php'), null, [$base], ['App\\Base']);
        $impl = $this->makeClass('App\\Impl', null, [$sub], [], null, ['App\\Sub'], []);
        $base->_bindImplementors([$sub, $impl]);

        self::assertTrue($base->isAssignableFrom('App\\Sub'));
        self::assertTrue($base->isAssignableFrom('App\\Impl'));
    }

    public function test_assignableTo_returns_false_for_unknown_external_class(): void
    {
        $foo = $this->makeClass('App\\Foo');
        self::assertFalse($foo->isAssignableTo('Some\\Unimported\\Class'));
    }

    /**
     * @param list<PhpInterface> $interfaces
     * @param list<PhpTrait> $traits
     * @param list<string> $interfaceNames
     * @param list<string> $traitNames
     */
    private function makeClass(
        string $fqcn,
        ?PhpClass $superclass = null,
        array $interfaces = [],
        array $traits = [],
        ?string $superclassName = null,
        array $interfaceNames = [],
        array $traitNames = [],
    ): PhpClass {
        return new PhpClass(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            $superclass,
            $interfaces,
            $traits,
            $superclassName,
            $interfaceNames,
            $traitNames,
        );
    }

    private function makeInterface(string $fqcn): PhpInterface
    {
        return new PhpInterface(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            [],
            [],
        );
    }

    private function makeTrait(string $fqcn): PhpTrait
    {
        return new PhpTrait(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            [],
            [],
        );
    }
}
