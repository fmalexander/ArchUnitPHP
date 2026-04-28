<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template F
 * @template T
 * @extends DescribedPredicate<F>
 */
final class OnResultOfPredicate extends DescribedPredicate
{
    /** @var \Closure(F): T */
    private readonly \Closure $function;

    /**
     * @param DescribedPredicate<T> $inner
     * @param callable(F): T $function
     */
    public function __construct(private readonly DescribedPredicate $inner, callable $function)
    {
        parent::__construct($inner->getDescription());
        $this->function = \Closure::fromCallable($function);
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        /** @var F $input */
        return $this->inner->test(($this->function)($input));
    }
}
