<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * Dogfood: ArchUnitPhp's own internals must obey their own architecture.
 *
 * The Lang layer hides its concrete builders, conditions, and config
 * loader inside `ArchUnitPhp\Lang\Internal\…` (mirrors Java's
 * package-private partitioning). PHP can't enforce that visibility, so we
 * stand it up as an architecture rule and run it as a regular PHPUnit test.
 *
 * Phase B Session 4 — single-rule scaffold; the full Phase D dogfood
 * suite (Core ⊥ Lang, Layered/Onion structural rules, etc.) lives at
 * Phase D.
 */
final class SelfHostedArchitectureTest extends TestCase
{
    public function test_core_does_not_depend_on_lang_internal(): void
    {
        $classes = (new ClassFileImporter())
            ->withImportOptions(new DoNotIncludeTests(), new DoNotIncludeVendor())
            ->importPath(__DIR__ . '/../../src');

        $rule = A::noClasses()
            ->that()->resideInANamespace('ArchUnitPhp.Core..')
            ->should()->dependOnClassesThat(
                PhpClassLikePredicates::resideInNamespace('ArchUnitPhp.Lang.Internal..'),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
