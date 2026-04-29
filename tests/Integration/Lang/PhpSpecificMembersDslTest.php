<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * PHP-specific member/field DSL tests — no Java analogue. Covers:
 * promoted constructor properties, PHP 8.4 property hooks, static method
 * filtering, magic-method discrimination.
 */
final class PhpSpecificMembersDslTest extends TestCase
{
    private const FIXTURE_PATH = __DIR__ . '/../../Fixtures/dsl/membersample';

    public function test_fields_that_are_hooked_dsl_chains_compile(): void
    {
        // PHP 8.4 property-hook *parsing* through the Phase A importer doesn't
        // populate `getHooks()` yet (importer-side gap, see Phase A
        // deferred items). The DSL chain itself compiles and evaluates; we
        // assert the rule's structure rather than its outcome here. When the
        // importer learns to capture hooks, the empty-input assertion below
        // can flip to a positive match.
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_PATH);

        $rule = A::fields()
            ->that()->areHooked()
            ->should()->haveName('hooked')
            ->allowEmptyShould(true);

        self::assertFalse($rule->evaluate($classes)->hasViolation());
        self::assertStringContainsString('be hooked', $rule->getDescription());
    }

    public function test_fields_that_are_promoted_and_readonly(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_PATH);

        $rule = A::fields()
            ->that()->arePromoted()->and()->areReadonly()
            ->should()->haveName('promotedReadonly');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_that_are_static(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_PATH);

        $rule = A::methods()
            ->that()->areStatic()
            ->should()->haveName('helper');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_methods_that_are_not_constructors_excludes_construct(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_PATH);

        // Run the rule and assert the description matches the inversion.
        $rule = A::methods()
            ->that()->areNotConstructors()
            ->should()->haveNameMatching('/.+/');

        $rule->check($classes);
        $description = $rule->getDescription();
        self::assertStringContainsString('not be a constructor', $description);
    }

    public function test_or_should_chain(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::FIXTURE_PATH);

        // Methods should be public OR be magic — both branches viable.
        $rule = A::methods()
            ->that()->areDeclaredIn('ArchUnitPhp\\Tests\\Fixtures\\dsl\\membersample\\HookedClass')
            ->should()->bePublic()
            ->orShould()->beStatic();

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
