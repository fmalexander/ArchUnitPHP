<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\tests;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;

#[AnalyzeClasses(paths: [__DIR__ . '/../analyzed'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
final class PassingArchitectureTest extends ArchTestCase
{
    private const APP_API_NS = 'ArchUnitPhp\\Tests\\Fixtures\\phpunit\\analyzed\\App\\Api\\..';
    private const APP_INTERNAL_NS = 'ArchUnitPhp\\Tests\\Fixtures\\phpunit\\analyzed\\App\\Internal\\..';

    public function testApiClassesResideInApiNamespace(): void
    {
        $this->assertRule(
            ArchRuleDefinition::classes()
                ->that()->haveNameMatching('#Controller$#')
                ->should()->resideInANamespace(self::APP_API_NS),
        );
    }

    public function testApiDoesNotDependOnInternal(): void
    {
        $this->assertRule(
            ArchRuleDefinition::noClasses()
                ->that()->resideInANamespace(self::APP_API_NS)
                ->should()->dependOnClassesThat(
                    PhpClassLikePredicates::resideInNamespace(self::APP_INTERNAL_NS),
                ),
        );
    }
}
