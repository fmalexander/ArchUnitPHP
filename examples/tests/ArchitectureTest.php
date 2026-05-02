<?php

declare(strict_types=1);

namespace Example\Tests;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;
use Example\Domain\HighRisk;
use Example\Domain\OrderRepository;
use Example\Domain\Persistable;

/**
 * Sample architecture tests that exercise the full Phase C surface against the
 * `examples/src/` codebase. Five passing rules show off each major rule shape
 * (namespace, inheritance, attribute-based, trait-usage, dependency
 * direction). The sixth rule deliberately fails to demonstrate the
 * violation-reporting UX — `OrderController` reaches into `Infrastructure\`,
 * which the layered-architecture rule forbids.
 */
#[AnalyzeClasses(paths: [__DIR__ . '/../src'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
final class ArchitectureTest extends ArchTestCase
{
    private const API_NS = 'Example\\Api\\..';
    private const APPLICATION_NS = 'Example\\Application\\..';
    private const DOMAIN_NS = 'Example\\Domain\\..';
    private const INFRASTRUCTURE_NS = 'Example\\Infrastructure\\..';

    public function testApiClassesResideInApiNamespace(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->haveNameMatching('#Controller$#')
                ->should()->resideInANamespace(self::API_NS),
        );
    }

    public function testRepositoryImplementationsLiveInInfrastructure(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->implement(OrderRepository::class)
                ->should()->resideInANamespace(self::INFRASTRUCTURE_NS),
        );
    }

    public function testHighRiskMarkerIsOnlyOnDomainClasses(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->areAnnotatedWith(HighRisk::class)
                ->should()->resideInANamespace(self::DOMAIN_NS),
        );
    }

    public function testPersistableTraitIsOnlyUsedInDomain(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->useTrait(Persistable::class)
                ->should()->resideInANamespace(self::DOMAIN_NS),
        );
    }

    public function testDomainHasNoOutboundDependencies(): void
    {
        $this->assertRule(
            ArchRuleDefinition::noClasses()
                ->that()->resideInANamespace(self::DOMAIN_NS)
                ->should()->dependOnClassesThat(
                    PhpClassLikePredicates::resideInAnyNamespace(
                        self::API_NS,
                        self::APPLICATION_NS,
                        self::INFRASTRUCTURE_NS,
                    ),
                ),
        );
    }

    /**
     * Deliberately fails: `OrderController` (Api) instantiates
     * `InMemoryOrderRepository` (Infrastructure) directly, which the layered
     * architecture forbids. Demonstrates how a violation appears in PHPUnit
     * output.
     */
    public function testApiDoesNotReachIntoInfrastructure(): void
    {
        $this->assertRule(
            ArchRuleDefinition::noClasses()
                ->that()->resideInANamespace(self::API_NS)
                ->should()->dependOnClassesThat(
                    PhpClassLikePredicates::resideInNamespace(self::INFRASTRUCTURE_NS),
                )
                ->because('Controllers should depend on Application services, not Infrastructure adapters'),
        );
    }
}
