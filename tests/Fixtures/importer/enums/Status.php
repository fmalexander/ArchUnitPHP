<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\enums;

enum Status: string implements Labelled
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
