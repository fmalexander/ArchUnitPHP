<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\tests;

use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeTests;
use ArchUnitPhp\Core\Importer\ImportOption\DoNotIncludeVendor;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;

/**
 * Abstract intermediate base — fixture for `InheritanceTest`. Demonstrates a
 * project-wide convention: every concrete arch test extends this and inherits
 * shared paths + DoNotInclude{Tests,Vendor}.
 */
#[AnalyzeClasses(paths: [__DIR__ . '/../analyzed'])]
#[DoNotIncludeTests]
#[DoNotIncludeVendor]
abstract class ProjectArchTestCase extends ArchTestCase
{
}
