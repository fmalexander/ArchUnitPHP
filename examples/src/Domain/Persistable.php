<?php

declare(strict_types=1);

namespace Example\Domain;

trait Persistable
{
    public function persistenceKey(): string
    {
        return static::class;
    }
}
