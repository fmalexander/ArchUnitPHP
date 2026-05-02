<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\tests;

use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition;

/**
 * Inherits `#[AnalyzeClasses]` + `#[DoNotIncludeTests]` + `#[DoNotIncludeVendor]`
 * from `ProjectArchTestCase`. Adds no own attributes — the config is purely
 * inherited.
 */
final class InheritedConfigArchitectureTest extends ProjectArchTestCase
{
    private const APP_DOMAIN_NS = 'ArchUnitPhp\\Tests\\Fixtures\\phpunit\\analyzed\\App\\Domain\\..';

    public function testDomainClassesResideInDomainNamespace(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->haveNameMatching('#Order$#')
                ->should()->resideInANamespace(self::APP_DOMAIN_NS),
        );
    }
}
