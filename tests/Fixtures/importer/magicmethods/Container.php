<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\magicmethods;

final class Container
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }

    public function __call(string $name, array $args): mixed
    {
        return null;
    }

    public static function __callStatic(string $name, array $args): mixed
    {
        return null;
    }
}
