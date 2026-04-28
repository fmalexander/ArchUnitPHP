<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T
 * @extends DescribedPredicate<T>
 */
final class DescribePredicate extends DescribedPredicate
{
    /** @var \Closure(T): bool */
    private readonly \Closure $predicate;

    /** @param callable(T): bool $predicate */
    public function __construct(string $description, callable $predicate)
    {
        parent::__construct($description);
        $this->predicate = \Closure::fromCallable($predicate);
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return ($this->predicate)($input);
    }
}
