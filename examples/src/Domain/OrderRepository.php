<?php

declare(strict_types=1);

namespace Example\Domain;

interface OrderRepository
{
    public function findById(string $id): ?Order;

    public function save(Order $order): void;
}
