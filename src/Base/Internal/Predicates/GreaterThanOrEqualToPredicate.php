<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T of int|float|string
 * @extends DescribedPredicate<T>
 */
final class GreaterThanOrEqualToPredicate extends DescribedPredicate
{
    /** @param T $value */
    public function __construct(private readonly int|float|string $value)
    {
        parent::__construct("greater than or equal to '%s'", $value);
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return $input >= $this->value;
    }
}
