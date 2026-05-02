<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\analyzed\App\Api;

use ArchUnitPhp\Tests\Fixtures\phpunit\analyzed\App\Domain\Order;

final class Controller
{
    public function show(Order $order): string
    {
        return $order->id();
    }
}
