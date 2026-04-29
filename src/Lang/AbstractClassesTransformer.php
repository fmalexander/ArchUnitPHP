<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Base\DescribedIterable;
use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * Default `ClassesTransformer` implementation that handles `that()` /
 * `as()` plumbing. Subclasses implement `doTransform()` to produce the
 * underlying iterable of items. Mirrors `lang/AbstractClassesTransformer.java`.
 *
 * @template T
 * @implements ClassesTransformer<T>
 */
abstract class AbstractClassesTransformer implements ClassesTransformer
{
    private string $description;

    /** @var DescribedPredicate<T>|null */
    private ?DescribedPredicate $filter;

    /**
     * @param DescribedPredicate<T>|null $filter
     */
    public function __construct(string $description, ?DescribedPredicate $filter = null)
    {
        $this->description = $description;
        $this->filter = $filter;
    }

    /**
     * Subclasses produce the raw item set from the imported classes, *before*
     * the `that()`-clause filter is applied.
     *
     * @return iterable<T>
     */
    abstract protected function doTransform(PhpClasses $classes): iterable;

    /**
     * @return DescribedIterable<T>
     */
    #[\Override]
    final public function transform(PhpClasses $classes): DescribedIterable
    {
        $items = $this->doTransform($classes);
        $filter = $this->filter;

        if ($filter === null) {
            $list = is_array($items) ? array_values($items) : iterator_to_array($items, false);
            return new \ArchUnitPhp\Lang\Internal\DescribedList($list, $this->description);
        }

        $kept = [];
        foreach ($items as $item) {
            if ($filter->test($item)) {
                $kept[] = $item;
            }
        }
        return new \ArchUnitPhp\Lang\Internal\DescribedList(
            $kept,
            sprintf('%s that %s', $this->description, $filter->getDescription()),
        );
    }

    /**
     * @param DescribedPredicate<T> $predicate
     */
    #[\Override]
    final public function that(DescribedPredicate $predicate): ClassesTransformer
    {
        $clone = clone $this;
        $clone->filter = $this->filter === null ? $predicate : $this->filter->and($predicate);
        return $clone;
    }

    #[\Override]
    final public function as(string $description, string|int|float ...$args): ClassesTransformer
    {
        $clone = clone $this;
        $clone->description = $args === [] ? $description : sprintf($description, ...$args);
        return $clone;
    }

    #[\Override]
    final public function getDescription(): string
    {
        if ($this->filter === null) {
            return $this->description;
        }
        return sprintf('%s that %s', $this->description, $this->filter->getDescription());
    }
}
