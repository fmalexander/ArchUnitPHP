<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\enums;

interface Labelled extends NamedThing
{
    public function label(): string;
}
