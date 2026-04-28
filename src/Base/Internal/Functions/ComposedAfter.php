<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Functions;

use ArchUnitPhp\Base\ChainableFunction;

/**
 * @internal
 * @template E
 * @template F
 * @template T
 * @extends ChainableFunction<E, T>
 */
final class ComposedAfter extends ChainableFunction
{
    /** @var \Closure(E): F */
    private readonly \Closure $before;

    /**
     * @param ChainableFunction<F, T> $self
     * @param callable(E): F $before
     */
    public function __construct(private readonly ChainableFunction $self, callable $before)
    {
        $this->before = \Closure::fromCallable($before);
    }

    #[\Override]
    public function __invoke(mixed $input): mixed
    {
        /** @var E $input */
        return ($this->self)(($this->before)($input));
    }
}
