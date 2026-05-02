<?php

declare(strict_types=1);

namespace Example\Domain;

#[HighRisk(reason: 'Mutating order state has financial implications')]
final class Order
{
    use Persistable;

    public function __construct(
        public readonly string $id,
        public readonly Money $total,
        private OrderStatus $status = OrderStatus::Pending,
    ) {
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function markPaid(): void
    {
        $this->status = OrderStatus::Paid;
    }
}
