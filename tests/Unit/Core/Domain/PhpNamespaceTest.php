<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpNamespace;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpNamespace::class)]
final class PhpNamespaceTest extends TestCase
{
    public function test_root_namespace(): void
    {
        $root = PhpNamespace::root();
        self::assertSame('', $root->getName());
        self::assertTrue($root->isRoot());
        self::assertSame([], $root->getSegments());
        self::assertNull($root->getParent());
    }

    public function test_named_namespace(): void
    {
        $ns = new PhpNamespace('Foo\\Bar\\Baz');
        self::assertSame('Foo\\Bar\\Baz', $ns->getName());
        self::assertFalse($ns->isRoot());
        self::assertSame(['Foo', 'Bar', 'Baz'], $ns->getSegments());
    }

    public function test_parent(): void
    {
        $deep = new PhpNamespace('Foo\\Bar\\Baz');
        $mid = $deep->getParent();
        self::assertNotNull($mid);
        self::assertSame('Foo\\Bar', $mid->getName());

        $top = $mid->getParent();
        self::assertNotNull($top);
        self::assertSame('Foo', $top->getName());

        $root = $top->getParent();
        self::assertNotNull($root);
        self::assertTrue($root->isRoot());

        self::assertNull($root->getParent());
    }

    public function test_of_class_name_strips_simple_name(): void
    {
        self::assertSame('Foo\\Bar', PhpNamespace::ofClassName('Foo\\Bar\\Baz')->getName());
        self::assertSame('Foo\\Bar', PhpNamespace::ofClassName('\\Foo\\Bar\\Baz')->getName());
        self::assertTrue(PhpNamespace::ofClassName('GlobalClass')->isRoot());
    }

    public function test_contains(): void
    {
        $foo = new PhpNamespace('Foo');
        $fooBar = new PhpNamespace('Foo\\Bar');
        $other = new PhpNamespace('Other');

        self::assertTrue($foo->contains($fooBar));
        self::assertTrue($foo->contains('Foo\\Bar\\Baz'));
        self::assertTrue($foo->contains('Foo'));
        self::assertFalse($foo->contains($other));
        self::assertFalse($foo->contains('FooBar'));

        self::assertTrue(PhpNamespace::root()->contains('Anything\\AtAll'));
    }

    public function test_string_form(): void
    {
        self::assertSame('Foo\\Bar', (string) new PhpNamespace('Foo\\Bar'));
        self::assertSame('', (string) PhpNamespace::root());
    }
}
