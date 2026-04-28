<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base;

use ArchUnitPhp\Base\Internal\Functions\ComposedAfter;
use ArchUnitPhp\Base\Internal\Functions\ComposedThen;

/**
 * @template F
 * @template T
 */
abstract class ChainableFunction
{
    /**
     * @param F $input
     * @return T
     */
    abstract public function __invoke(mixed $input): mixed;

    /**
     * Pre-composition: returns a function that first applies the given function, then this one.
     *
     * @template E
     * @param callable(E): F $function
     * @return ChainableFunction<E, T>
     */
    public function after(callable $function): ChainableFunction
    {
        return new ComposedAfter($this, $function);
    }

    /**
     * Post-composition: returns a function that first applies this function, then the given one.
     *
     * @template U
     * @param callable(T): U $function
     * @return ChainableFunction<F, U>
     */
    public function then(callable $function): ChainableFunction
    {
        return new ComposedThen($this, $function);
    }

    /**
     * Bridges into a predicate by composing on the function's result.
     *
     * @param DescribedPredicate<T> $predicate
     * @return DescribedPredicate<F>
     */
    public function is(DescribedPredicate $predicate): DescribedPredicate
    {
        return $predicate->onResultOf($this);
    }
}
