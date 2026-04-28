<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\accesses;

final class MagicTarget
{
    public function __call(string $name, array $args): mixed
    {
        return null;
    }

    public function __get(string $name): mixed
    {
        return null;
    }
}
