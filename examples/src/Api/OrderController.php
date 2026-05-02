<?php

declare(strict_types=1);

namespace Example\Api;

use Example\Application\MarkOrderPaidHandler;
use Example\Infrastructure\InMemoryOrderRepository;

/**
 * Deliberately reaches into Infrastructure (InMemoryOrderRepository) to set
 * up a violation of the layered-architecture rule (Api → Application is OK,
 * Api → Infrastructure is not).
 */
final readonly class OrderController
{
    private MarkOrderPaidHandler $handler;

    public function __construct()
    {
        // Direct construction of an Infrastructure class from the Api layer
        // breaks the layered-architecture rule.
        $this->handler = new MarkOrderPaidHandler(new InMemoryOrderRepository());
    }

    public function markPaid(string $orderId): void
    {
        $this->handler->handle($orderId);
    }
}
