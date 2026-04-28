<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\accesses;

final class Target
{
    public const string CONST_VALUE = 'C';

    public static int $counter = 0;

    public string $publicProp = 'p';

    public function callee(): string
    {
        return 'ok';
    }

    public static function staticCallee(): int
    {
        return 1;
    }
}
