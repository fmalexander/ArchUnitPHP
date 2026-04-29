<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Core\Domain;

use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassKind;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\SourceCodeLocation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpInterface::class)]
final class PhpInterfaceTest extends TestCase
{
    public function test_interface_kind(): void
    {
        $iface = $this->makeInterface('App\\Foo');
        self::assertSame(PhpClassKind::INTERFACE, $iface->getKind());
    }

    public function test_extended_interfaces(): void
    {
        $base = $this->makeInterface('App\\Base');
        $other = $this->makeInterface('App\\Other');

        $derived = new PhpInterface(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$base, $other],
        );

        self::assertSame([$base, $other], $derived->getExtendedInterfaces());
    }

    public function test_implementors_default_empty_until_bound(): void
    {
        $iface = $this->makeInterface('App\\Foo');
        self::assertSame([], $iface->getImplementors());

        $impl = new PhpClass(
            'App\\Impl',
            [],
            [],
            new SourceCodeLocation('/Impl.php'),
            null,
            null,
            [$iface],
            [],
        );

        $iface->_bindImplementors([$impl]);
        self::assertSame([$impl], $iface->getImplementors());
    }

    public function test_extended_interfaces_preserve_declaration_order(): void
    {
        $a = $this->makeInterface('App\\A');
        $b = $this->makeInterface('App\\B');
        $c = $this->makeInterface('App\\C');
        $derived = new PhpInterface(
            'App\\Derived',
            [],
            [],
            new SourceCodeLocation('/Derived.php'),
            null,
            [$a, $b, $c],
            ['App\\A', 'App\\B', 'App\\C'],
        );

        self::assertSame([$a, $b, $c], $derived->getExtendedInterfaces());
        self::assertSame(['App\\A', 'App\\B', 'App\\C'], $derived->getExtendedInterfaceNames());
    }

    public function test_implementors_includes_subinterfaces_after_binding(): void
    {
        $base = $this->makeInterface('App\\Base');
        $sub = $this->makeInterface('App\\Sub', [$base]);
        $impl = new PhpClass('App\\Impl', [], [], new SourceCodeLocation('/Impl.php'), null, null, [$sub], []);

        // ClassGraphCreator binds sub-interfaces alongside concrete implementors —
        // mirror that wiring here.
        $base->_bindImplementors([$sub, $impl]);

        $names = array_map(static fn ($x) => $x->getFullName(), $base->getImplementors());
        self::assertContains('App\\Sub', $names);
        self::assertContains('App\\Impl', $names);
    }

    public function test_get_all_implementors_walks_subinterfaces_and_subclasses(): void
    {
        $base = $this->makeInterface('App\\Base');
        $sub = $this->makeInterface('App\\Sub', [$base]);
        $implA = new PhpClass('App\\A', [], [], new SourceCodeLocation('/A.php'), null, null, [$base], []);
        $subA = new PhpClass('App\\SubA', [], [], new SourceCodeLocation('/SA.php'), null, $implA, [], [], 'App\\A');
        $implB = new PhpClass('App\\B', [], [], new SourceCodeLocation('/B.php'), null, null, [$sub], []);

        $base->_bindImplementors([$sub, $implA]);
        $sub->_bindImplementors([$implB]);
        $implA->_bindSubclasses([$subA]);

        $names = array_map(static fn ($x) => $x->getFullName(), $base->getAllImplementors());
        sort($names);
        self::assertSame(['App\\A', 'App\\B', 'App\\Sub', 'App\\SubA'], $names);
    }

    /**
     * @param list<PhpInterface> $extends
     */
    private function makeInterface(string $fqcn, array $extends = []): PhpInterface
    {
        return new PhpInterface(
            $fqcn,
            [],
            [],
            new SourceCodeLocation('/' . str_replace('\\', '/', $fqcn) . '.php'),
            null,
            $extends,
        );
    }
}
