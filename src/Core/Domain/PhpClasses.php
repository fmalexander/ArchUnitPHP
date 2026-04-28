<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Base\DescribedIterable;

/**
 * The result of importing a set of PHP files: an iterable, lookup-by-FQCN
 * collection of `PhpClassLike` instances.
 *
 * Filtering DSL (`that()`/`should()` etc.) lands in Phase B; in Phase A this
 * collection only supports basic introspection (iteration, lookup, and a
 * raw-callable `that()` filter for tests / pre-DSL usage).
 *
 * @implements DescribedIterable<PhpClassLike>
 */
final class PhpClasses implements DescribedIterable, \Countable
{
    /** @var array<string, PhpClassLike> */
    private readonly array $byFqcn;

    private readonly string $description;

    /**
     * @param iterable<PhpClassLike> $classes
     */
    public function __construct(iterable $classes, string $description = 'classes')
    {
        $byFqcn = [];
        foreach ($classes as $class) {
            $byFqcn[$class->fqcn] = $class;
        }
        $this->byFqcn = $byFqcn;
        $this->description = $description;
    }

    /**
     * @return list<PhpClassLike>
     */
    public function asList(): array
    {
        return array_values($this->byFqcn);
    }

    public function contains(string $fqcn): bool
    {
        return isset($this->byFqcn[$fqcn]);
    }

    public function get(string $fqcn): PhpClassLike
    {
        if (!isset($this->byFqcn[$fqcn])) {
            throw new \OutOfBoundsException(sprintf('No class with FQCN %s in this collection.', $fqcn));
        }
        return $this->byFqcn[$fqcn];
    }

    public function tryGet(string $fqcn): ?PhpClassLike
    {
        return $this->byFqcn[$fqcn] ?? null;
    }

    /**
     * Filter by an arbitrary predicate. The Phase B DSL will replace this
     * with a richer fluent API that captures predicate descriptions for
     * failure messages; Phase A consumers pass a raw callable.
     *
     * @param callable(PhpClassLike): bool $predicate
     */
    public function that(callable $predicate, string $description = 'matching'): self
    {
        $filtered = [];
        foreach ($this->byFqcn as $class) {
            if ($predicate($class)) {
                $filtered[] = $class;
            }
        }
        return new self($filtered, $this->description . ' ' . $description);
    }

    #[\Override]
    public function count(): int
    {
        return count($this->byFqcn);
    }

    /**
     * @return \Generator<string, PhpClassLike>
     */
    #[\Override]
    public function getIterator(): \Generator
    {
        foreach ($this->byFqcn as $fqcn => $class) {
            yield $fqcn => $class;
        }
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->description;
    }
}
