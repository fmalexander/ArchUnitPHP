<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpClassLike;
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
