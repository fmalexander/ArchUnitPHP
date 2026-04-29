<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\dsl\multiattributes;

/**
 * Fixture for repeatable-attribute matching tests. PHP attributes marked
 * `IS_REPEATABLE` may be applied multiple times to the same target —
 * `annotatedWith($routeAttr::class)` should match if any application matches.
 */
#[RouteAttribute('/users', 'GET')]
#[RouteAttribute('/users', 'POST')]
#[RouteAttribute('/users/{id}', 'DELETE')]
final class MultiRoutedController
{
}
