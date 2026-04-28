<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\accesses;

trait MyTrait
{
    public function fromTrait(): string
    {
        return 'trait';
    }
}
