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

    /**
     * The classes whose namespace is exactly the given namespace, or — when
     * `$includeSubnamespaces` is true — whose namespace is contained within it.
     * The returned collection inherits a description that reflects the slice
     * (`classes in namespace Foo\Bar` / `classes in namespace tree Foo\Bar`).
     *
     * Phase D's layered/onion/Slices architectures consume this; Phase B's
     * `resideInNamespace(...)` predicate is implemented on top of it.
     */
    public function classesInNamespace(PhpNamespace|string $namespace, bool $includeSubnamespaces = false): self
    {
        $target = $namespace instanceof PhpNamespace ? $namespace : new PhpNamespace($namespace);
        $filtered = [];
        foreach ($this->byFqcn as $class) {
            $classNs = $class->getNamespace()->getName();
            $matches = $includeSubnamespaces
                ? $target->contains($classNs)
                : $classNs === $target->getName();
            if ($matches) {
                $filtered[] = $class;
            }
        }
        $description = $includeSubnamespaces
            ? sprintf('in namespace tree %s', $target->getName())
            : sprintf('in namespace %s', $target->getName());
        return new self($filtered, $this->description . ' ' . $description);
    }

    /**
     * Distinct namespaces of all classes in this collection, deduplicated and
     * sorted lexicographically. The root (global) namespace appears as
     * `PhpNamespace::root()` if any classes live in the global namespace.
     *
     * @return list<PhpNamespace>
     */
    public function getNamespaces(): array
    {
        $seen = [];
        foreach ($this->byFqcn as $class) {
            $name = $class->getNamespace()->getName();
            $seen[$name] = true;
        }
        $names = array_keys($seen);
        sort($names);
        return array_map(static fn (string $n): PhpNamespace => new PhpNamespace($n), $names);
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
