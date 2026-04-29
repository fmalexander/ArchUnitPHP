<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpNamespace;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpClasses::class)]
final class PhpClassesTest extends TestCase
{
    public function test_lookup_by_fqcn(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $classes = new PhpClasses([$foo, $bar]);

        self::assertSame($foo, $classes->get('App\\Foo'));
        self::assertSame($bar, $classes->tryGet('App\\Bar'));
        self::assertTrue($classes->contains('App\\Foo'));
        self::assertFalse($classes->contains('App\\Missing'));
        self::assertNull($classes->tryGet('App\\Missing'));
    }

    public function test_get_throws_on_missing(): void
    {
        $classes = new PhpClasses([]);

        $this->expectException(\OutOfBoundsException::class);
        $classes->get('App\\Missing');
    }

    public function test_count_and_iteration(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $classes = new PhpClasses([$foo, $bar]);

        self::assertCount(2, $classes);

        $iterated = [];
        foreach ($classes as $fqcn => $class) {
            $iterated[$fqcn] = $class;
        }
        self::assertSame(['App\\Foo' => $foo, 'App\\Bar' => $bar], $iterated);
    }

    public function test_filter_by_predicate(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $other = $this->makeClass('Other\\Baz');
        $classes = new PhpClasses([$foo, $bar, $other]);

        $appOnly = $classes->that(
            static fn (PhpClassLike $c): bool => str_starts_with($c->getFullName(), 'App\\'),
            'in App namespace',
        );

        self::assertCount(2, $appOnly);
        self::assertTrue($appOnly->contains('App\\Foo'));
        self::assertTrue($appOnly->contains('App\\Bar'));
        self::assertFalse($appOnly->contains('Other\\Baz'));
        self::assertSame('classes in App namespace', $appOnly->getDescription());
    }

    public function test_default_description(): void
    {
        $classes = new PhpClasses([]);
        self::assertSame('classes', $classes->getDescription());
    }

    public function test_as_list_returns_indexed_array(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $classes = new PhpClasses([$foo, $bar]);

        self::assertSame([$foo, $bar], $classes->asList());
    }

    public function test_classes_in_namespace_exact_match(): void
    {
        $foo = $this->makeClass('App\\Domain\\Foo');
        $bar = $this->makeClass('App\\Domain\\Bar');
        $deep = $this->makeClass('App\\Domain\\Inner\\Baz');
        $other = $this->makeClass('Other\\Service');
        $classes = new PhpClasses([$foo, $bar, $deep, $other]);

        $domain = $classes->classesInNamespace('App\\Domain');
        self::assertCount(2, $domain);
        self::assertTrue($domain->contains('App\\Domain\\Foo'));
        self::assertTrue($domain->contains('App\\Domain\\Bar'));
        self::assertFalse($domain->contains('App\\Domain\\Inner\\Baz'));
        self::assertSame('classes in namespace App\\Domain', $domain->getDescription());
    }

    public function test_classes_in_namespace_tree_includes_subnamespaces(): void
    {
        $foo = $this->makeClass('App\\Domain\\Foo');
        $deep = $this->makeClass('App\\Domain\\Inner\\Baz');
        $other = $this->makeClass('App\\Lookalike\\Thing');
        $classes = new PhpClasses([$foo, $deep, $other]);

        $tree = $classes->classesInNamespace('App\\Domain', includeSubnamespaces: true);
        self::assertCount(2, $tree);
        self::assertTrue($tree->contains('App\\Domain\\Foo'));
        self::assertTrue($tree->contains('App\\Domain\\Inner\\Baz'));
        self::assertFalse($tree->contains('App\\Lookalike\\Thing'));
        self::assertSame('classes in namespace tree App\\Domain', $tree->getDescription());
    }

    public function test_classes_in_namespace_accepts_php_namespace_instance(): void
    {
        $foo = $this->makeClass('App\\Domain\\Foo');
        $classes = new PhpClasses([$foo]);

        $filtered = $classes->classesInNamespace(new PhpNamespace('App\\Domain'));
        self::assertCount(1, $filtered);
    }

    public function test_classes_in_namespace_returns_empty_for_unknown(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $classes = new PhpClasses([$foo]);

        self::assertCount(0, $classes->classesInNamespace('Other\\Missing'));
    }

    public function test_get_namespaces_returns_distinct_sorted(): void
    {
        $a = $this->makeClass('Z\\A');
        $b = $this->makeClass('A\\B');
        $c = $this->makeClass('A\\C');
        $d = $this->makeClass('M\\D');
        $classes = new PhpClasses([$a, $b, $c, $d]);

        $names = array_map(static fn (PhpNamespace $n): string => $n->getName(), $classes->getNamespaces());
        self::assertSame(['A', 'M', 'Z'], $names);
    }

    public function test_get_namespaces_includes_root_for_global_classes(): void
    {
        $global = $this->makeClass('Global_Class');
        $namespaced = $this->makeClass('App\\Foo');
        $classes = new PhpClasses([$global, $namespaced]);

        $names = array_map(static fn (PhpNamespace $n): string => $n->getName(), $classes->getNamespaces());
        self::assertContains('', $names);
        self::assertContains('App', $names);
    }

    public function test_filter_returns_new_instance_immutable(): void
    {
        $foo = $this->makeClass('App\\Foo');
        $bar = $this->makeClass('App\\Bar');
        $classes = new PhpClasses([$foo, $bar]);
        $filtered = $classes->that(
            static fn (PhpClassLike $c): bool => $c->getFullName() === 'App\\Foo',
            'named Foo',
        );

        self::assertNotSame($classes, $filtered);
        self::assertCount(2, $classes); // original unchanged
        self::assertCount(1, $filtered);
    }

    private function makeClass(string $fqcn): PhpClass
    {
        return new PhpClass(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            null,
            [],
            [],
        );
    }
}
