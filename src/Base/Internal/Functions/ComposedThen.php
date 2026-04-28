<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Functions;

use ArchUnitPhp\Base\ChainableFunction;

/**
 * @internal
 * @template F
 * @template T
 * @template U
 * @extends ChainableFunction<F, U>
 */
final class ComposedThen extends ChainableFunction
{
    /** @var \Closure(T): U */
    private readonly \Closure $after;

    /**
     * @param ChainableFunction<F, T> $self
     * @param callable(T): U $after
     */
    public function __construct(private readonly ChainableFunction $self, callable $after)
    {
        $this->after = \Closure::fromCallable($after);
    }

    #[\Override]
    public function __invoke(mixed $input): mixed
    {
        /** @var F $input */
        return ($this->after)(($this->self)($input));
    }
}
