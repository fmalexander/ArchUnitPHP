<?php

declare(strict_types=1);

namespace Example\Application;

use Example\Domain\Order;
use Example\Domain\OrderRepository;

final readonly class MarkOrderPaidHandler
{
    public function __construct(private OrderRepository $orders)
    {
    }

    public function handle(string $orderId): void
    {
        $order = $this->orders->findById($orderId);
        if ($order === null) {
            return;
        }
        $order->markPaid();
        $this->orders->save($order);
    }
}
