<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\tests;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;

/**
 * Deliberately violates the rule that `App\Internal\..` must not depend on
 * `App\Api\..` (Internal/Helper.php imports Api/Controller). Used by
 * EndToEndTest to confirm violations are reported as PHPUnit failures with
 * a useful message body.
 */
#[AnalyzeClasses(paths: [__DIR__ . '/../analyzed'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
final class FailingArchitectureTest extends ArchTestCase
{
    private const APP_API_NS = 'ArchUnitPhp\\Tests\\Fixtures\\phpunit\\analyzed\\App\\Api\\..';
    private const APP_INTERNAL_NS = 'ArchUnitPhp\\Tests\\Fixtures\\phpunit\\analyzed\\App\\Internal\\..';

    public function testInternalDoesNotDependOnApi(): void
    {
        $this->assertRule(
            ArchRuleDefinition::noClasses()
                ->that()->resideInANamespace(self::APP_INTERNAL_NS)
                ->should()->dependOnClassesThat(
                    PhpClassLikePredicates::resideInNamespace(self::APP_API_NS),
                ),
        );
    }
}
