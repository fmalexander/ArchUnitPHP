<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\analyzed\App\Domain;

final class Order
{
    public function __construct(private readonly string $id)
    {
    }

    public function id(): string
    {
        return $this->id;
    }
}
