<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpMethodCall;
use ArchUnitPhp\Core\Domain\Access\PhpTraitUse;
use ArchUnitPhp\Core\Domain\Access\Target\PhpUnresolvedTarget;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpTrait;
use ArchUnitPhp\Core\Importer\ClassFileImporter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Phase A Session 3 acceptance gate: import the whole `tests/Fixtures/importer`
 * tree at once and assert the cross-cutting properties listed in the
 * Phase A plan's §Verification block.
 */
#[CoversClass(ClassFileImporter::class)]
final class ImportFixtureProjectTest extends TestCase
{
    private const FIXTURE_ROOT = __DIR__ . '/../Fixtures/importer';

    public function test_imports_class_kinds_across_the_whole_fixture_tree(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);

        $byKind = ['class' => 0, 'interface' => 0, 'trait' => 0, 'enum' => 0];
        foreach ($classes as $cls) {
            $byKind[match (true) {
                $cls instanceof PhpEnum => 'enum',
                $cls instanceof PhpInterface => 'interface',
                $cls instanceof PhpTrait => 'trait',
                $cls instanceof PhpClass => 'class',
                default => 'class',
            }]++;
        }

        self::assertGreaterThan(0, $byKind['class']);
        self::assertGreaterThan(0, $byKind['interface']);
        self::assertGreaterThan(0, $byKind['trait']);
        self::assertGreaterThan(0, $byKind['enum']);
    }

    public function test_known_method_access_includes_expected_method_call(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);
        $origin = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Origin');
        $caller = $origin->getMethod('callsAndAccesses');

        $callsToCallee = array_filter(
            $caller->getAccessesFromSelf(),
            fn (PhpAccess $a): bool =>
                $a instanceof PhpMethodCall
                && $a->getTarget()->getName() === 'callee'
                && $a->getTarget()->getOwnerFqcn() === 'ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Target',
        );
        self::assertNotEmpty($callsToCallee);
    }

    public function test_magic_method_declarer_has_isMagic_true(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);
        $magic = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\magicmethods\\Container');
        self::assertTrue($magic->getMethod('__call')->isMagic());
    }

    public function test_dynamic_access_surfaces_unresolved_target(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);
        $hasUnresolved = false;
        foreach ($classes as $cls) {
            foreach ($cls->getAccessesFromSelf() as $access) {
                if ($access->getTarget() instanceof PhpUnresolvedTarget) {
                    $hasUnresolved = true;
                    break 2;
                }
            }
        }
        self::assertTrue($hasUnresolved, 'expected at least one access with PhpUnresolvedTarget across the fixture tree');
    }

    public function test_trait_using_class_emits_traituse_access_and_lists_trait(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);
        $origin = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\Origin');
        self::assertInstanceOf(PhpClass::class, $origin);

        $traitNames = array_map(static fn (PhpTrait $t): string => $t->getFullName(), $origin->getTraits());
        self::assertContains('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\MyTrait', $traitNames);

        $traitUses = array_filter(
            $origin->getAccessesFromSelf(),
            fn (PhpAccess $a): bool => $a instanceof PhpTraitUse,
        );
        self::assertNotEmpty($traitUses);
    }

    public function test_enum_cases_match_source_declarations(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_ROOT);
        $status = $classes->get('ArchUnitPhp\\Tests\\Fixtures\\importer\\enums\\Status');
        self::assertInstanceOf(PhpEnum::class, $status);

        $caseNames = array_map(
            static fn (\ArchUnitPhp\Core\Domain\PhpEnumCase $c): string => $c->name,
            $status->getCases(),
        );
        self::assertSame(['Open', 'Closed'], $caseNames);
    }
}
