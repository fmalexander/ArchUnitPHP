<?php

declare(strict_types=1);

namespace Example\Infrastructure;

use Example\Domain\Order;
use Example\Domain\OrderRepository;

final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<string, Order> */
    private array $orders = [];

    #[\Override]
    public function findById(string $id): ?Order
    {
        return $this->orders[$id] ?? null;
    }

    #[\Override]
    public function save(Order $order): void
    {
        $this->orders[$order->id] = $order;
    }
}
