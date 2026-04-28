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
