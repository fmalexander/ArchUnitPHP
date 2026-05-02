<?php

declare(strict_types=1);

namespace Example\Domain;

final readonly class Money
{
    public function __construct(public int $amountInCents, public string $currency)
    {
    }
}
