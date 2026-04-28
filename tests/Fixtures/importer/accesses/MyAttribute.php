<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\accesses;

#[\Attribute]
final class MyAttribute
{
    public function __construct(public readonly string $name = '')
    {
    }
}
