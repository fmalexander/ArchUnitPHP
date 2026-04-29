<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\dsl\multiattributes;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class RouteAttribute
{
    public function __construct(
        public readonly string $path,
        public readonly string $method = 'GET',
    ) {}
}
