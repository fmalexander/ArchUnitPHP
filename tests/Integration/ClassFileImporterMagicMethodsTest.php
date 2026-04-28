<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpPropertyAccess;
use ArchUnitPhp\Core\Domain\Access\PhpStaticMethodCall;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassFileImporter::class)]
final class ClassFileImporterMagicMethodsTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/importer/magicmethods';

    public function test_magic_method_declarers_are_marked_magic(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $container = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\magicmethods\\Container');
        self::assertTrue($container->getMethod('__call')->isMagic());
        self::assertTrue($container->getMethod('__callStatic')->isMagic());
        self::assertTrue($container->getMethod('__get')->isMagic());
        self::assertTrue($container->getMethod('__set')->isMagic());
    }

    public function test_calls_to_undeclared_method_on_magic_target_flag_isMagic_true(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $user = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\magicmethods\\User');

        $magicCalls = array_values(array_filter(
            $user->getAccessesFromSelf(),
            fn (PhpAccess $a): bool => $a instanceof PhpMethodCall && $a->isMagic(),
        ));
        self::assertNotEmpty($magicCalls);
        self::assertNull($magicCalls[0]->getTarget()->resolveMember(), 'Magic call should not resolve to a real method');

        $magicStatic = array_values(array_filter(
            $user->getAccessesFromSelf(),
            fn (PhpAccess $a): bool => $a instanceof PhpStaticMethodCall && $a->isMagic(),
        ));
        self::assertNotEmpty($magicStatic);
    }

    public function test_property_access_to_undeclared_property_on_magic_target_flag_isMagic_true(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $user = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\magicmethods\\User');

        $magicProps = array_values(array_filter(
            $user->getAccessesFromSelf(),
            fn (PhpAccess $a): bool => $a instanceof PhpPropertyAccess && $a->isMagic(),
        ));
        self::assertNotEmpty($magicProps);
    }
}
