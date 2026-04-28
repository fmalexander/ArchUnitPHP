<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\sample;

final class PoliteGreeter implements Greeter
{
    use PoliteTrait;

    public const string DEFAULT_GREETING = 'Hello';

    public function __construct(
        public readonly string $greeting = self::DEFAULT_GREETING,
    ) {}

    #[\Override]
    public function greet(string $name): string
    {
        return $this->greeting . ', ' . $name . ', ' . $this->please();
    }
}
