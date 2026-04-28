<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\composerautoload\Src;

final class Hello
{
    public function greet(string $name): string
    {
        return 'Hello, ' . $name;
    }
}
