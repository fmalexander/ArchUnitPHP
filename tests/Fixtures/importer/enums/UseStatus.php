<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\enums;

final class UseStatus
{
    public function showCase(): string
    {
        return Status::Open->label();
    }
}
