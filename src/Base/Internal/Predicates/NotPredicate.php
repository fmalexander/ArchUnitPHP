<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T
 * @extends DescribedPredicate<T>
 */
final class NotPredicate extends DescribedPredicate
{
    /** @param DescribedPredicate<T> $inner */
    public function __construct(private readonly DescribedPredicate $inner)
    {
        parent::__construct('not ' . $inner->getDescription());
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return !$this->inner->test($input);
    }
}
