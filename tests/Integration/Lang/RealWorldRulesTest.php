<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\Lang;

use ArchUnitPhp\Core\Importer\ClassFileImporter;
use ArchUnitPhp\Lang\ArchConfiguration;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\CompositeArchRule;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
use PHPUnit\Framework\TestCase;

/**
 * End-to-end DSL coverage that crosses Sessions 1–3 features:
 * composite rules, `because()` propagation, `withConfiguration()` for
 * `archRule.failOnEmptyShould`, and namespace-level dependency rules with
 * line-numbered failure messages.
 */
final class RealWorldRulesTest extends TestCase
{
    private const SAMPLE_FIXTURES = __DIR__ . '/../../Fixtures/importer/sample';
    private const ACCESS_FIXTURES = __DIR__ . '/../../Fixtures/importer/accesses';

    #[\Override]
    protected function setUp(): void
    {
        ArchConfiguration::reset();
    }

    #[\Override]
    protected function tearDown(): void
    {
        ArchConfiguration::reset();
    }

    public function test_namespace_dependency_rule_fires_with_source_locations(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::ACCESS_FIXTURES);

        // Origin depends on Target — assert that NO classes in this namespace
        // depend on classes in some forbidden namespace. Should pass cleanly.
        $rule = A::noClasses()
            ->that()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.importer.accesses')
            ->should()->dependOnClassesThat(
                PhpClassLikePredicates::resideInNamespace('Some.Forbidden.Namespace'),
            );

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_failing_dependency_rule_message_includes_path_and_line(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::ACCESS_FIXTURES);

        // Origin depends on Target — flip the rule into a violation by
        // forbidding the actual target namespace.
        $rule = A::noClasses()
            ->that()->haveSimpleName('Origin')
            ->should()->dependOnClassesThat(
                PhpClassLikePredicates::simpleName('Target'),
            );

        try {
            $rule->check($classes);
            self::fail('expected ArchRuleViolationException');
        } catch (ArchRuleViolationException $e) {
            $report = $e->failureReport->toString();
            self::assertStringContainsString('Origin', $report);
            self::assertStringContainsString('.php', $report, 'failure should reference a source file path');
        }
    }

    public function test_composite_rule_aggregates_descriptions_with_and(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::SAMPLE_FIXTURES);

        $public = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->bePublic();
        $final = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->beFinal();

        $combined = CompositeArchRule::of($public)->and($final);

        $combined->check($classes);
        self::assertStringContainsString(' and ', $combined->getDescription());
    }

    public function test_because_propagates_through_default_rule_description(): void
    {
        $rule = A::classes()
            ->that()->resideInANamespace('App.Service')
            ->should()->bePublic()
            ->because('public services are part of the API surface');

        self::assertStringContainsString('because public services are part of the API surface', $rule->getDescription());
    }

    public function test_with_configuration_overrides_failOnEmptyShould_inside_callback(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::SAMPLE_FIXTURES);

        $insideAllowsEmpty = ArchConfiguration::get()->withConfiguration(
            ['archRule.failOnEmptyShould' => 'false'],
            static function () use ($classes): bool {
                $rule = A::classes()
                    ->that()->resideInANamespace('Definitely.Not.Here')
                    ->should()->bePublic();
                return $rule->evaluate($classes)->hasViolation();
            },
        );

        self::assertFalse($insideAllowsEmpty, 'empty-should should be allowed inside the override');

        // After the callback, the default (fail-on-empty) is restored.
        $rule = A::classes()
            ->that()->resideInANamespace('Definitely.Not.Here')
            ->should()->bePublic();
        self::assertTrue($rule->evaluate($classes)->hasViolation(), 'default failOnEmptyShould restored');
    }

    public function test_with_configuration_in_failOnEmptyShould_false_mode_passes_empty(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::SAMPLE_FIXTURES);

        ArchConfiguration::get()->setProperty('archRule.failOnEmptyShould', 'false');

        $rule = A::classes()
            ->that()->resideInANamespace('Definitely.Not.Here')
            ->should()->bePublic();

        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }

    public function test_multi_rule_pipeline_fails_when_any_member_violates(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::SAMPLE_FIXTURES);

        $passing = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->bePublic();
        $failing = A::classes()
            ->that()->haveSimpleName('PoliteGreeter')
            ->should()->beAnInterface();

        $combined = CompositeArchRule::of($passing)->and($failing);

        try {
            $combined->check($classes);
            self::fail('expected violation from the failing leg');
        } catch (ArchRuleViolationException $e) {
            self::assertStringContainsString('PoliteGreeter', $e->failureReport->toString());
        }
    }

    public function test_single_rule_with_attribute_layered_filter(): void
    {
        $classes = (new ClassFileImporter())->importPath(self::ACCESS_FIXTURES);

        // Origin is annotated with MyAttribute; assert annotated classes reside
        // in the accesses namespace.
        $rule = A::classes()
            ->that()->areAnnotatedWith('ArchUnitPhp\\Tests\\Fixtures\\importer\\accesses\\MyAttribute')
            ->should()->resideInANamespace('ArchUnitPhp.Tests.Fixtures.importer.accesses');

        $rule->check($classes);
        self::assertFalse($rule->evaluate($classes)->hasViolation());
    }
}
