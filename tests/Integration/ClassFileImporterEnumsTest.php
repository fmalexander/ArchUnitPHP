<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpConstantAccess;
use ArchUnitPhp\Core\Domain\Access\Target\PhpConstantTarget;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpEnumCase;
use ArchUnitPhp\Core\Domain\Type\PhpPrimitiveType;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ClassFileImporter::class)]
final class ClassFileImporterEnumsTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures/importer/enums';

    public function test_backed_enum_implementing_interface_imports_correctly(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $status = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\Status');
        self::assertInstanceOf(PhpEnum::class, $status);
        self::assertTrue($status->isBacked());
        self::assertSame(PhpPrimitiveType::STRING, $status->getBackingType());

        $cases = $status->getCases();
        self::assertCount(2, $cases);
        self::assertContains('Open', array_map(static fn (PhpEnumCase $c): string => $c->name, $cases));
        self::assertContains('Closed', array_map(static fn (PhpEnumCase $c): string => $c->name, $cases));
    }

    public function test_enum_case_access_resolves_to_case_target(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $caller = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\UseStatus');

        $caseHits = array_values(array_filter(
            $caller->getAccessesFromSelf(),
            fn (PhpAccess $a): bool => $a instanceof PhpConstantAccess && $a->getTarget()->getName() === 'Open',
        ));
        self::assertNotEmpty($caseHits);

        $target = $caseHits[0]->getTarget();
        self::assertInstanceOf(PhpConstantTarget::class, $target);
        self::assertInstanceOf(PhpEnumCase::class, $target->resolveConstant());
    }

    public function test_enum_implementor_listed_on_interface(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $iface = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\Labelled');
        self::assertInstanceOf(\ArchUnitPhp\Core\Domain\PhpInterface::class, $iface);
        $names = array_map(static fn (\ArchUnitPhp\Core\Domain\PhpClassLike $c): string => $c->getFullName(), $iface->getImplementors());
        self::assertContains('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\Status', $names);
    }

    public function test_interface_extending_interface_appears_in_parents_implementors(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURES);
        $parent = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\NamedThing');
        self::assertInstanceOf(\ArchUnitPhp\Core\Domain\PhpInterface::class, $parent);
        $names = array_map(static fn (\ArchUnitPhp\Core\Domain\PhpClassLike $c): string => $c->getFullName(), $parent->getImplementors());
        self::assertContains('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\Labelled', $names);
    }
}
