<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal;

use ArchUnitPhp\Base\DescribedIterable;

/**
 * Lightweight `DescribedIterable<T>` over a plain array. The DSL builders
 * never expose this type publicly — callers see `DescribedIterable<T>` and
 * iterate.
 *
 * @internal
 *
 * @template T
 * @implements DescribedIterable<T>
 */
final class DescribedList implements DescribedIterable
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        private readonly array $items,
        private readonly string $description,
    ) {
    }

    /**
     * @return list<T>
     */
    public function asList(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }

    #[\Override]
    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->description;
    }
}
