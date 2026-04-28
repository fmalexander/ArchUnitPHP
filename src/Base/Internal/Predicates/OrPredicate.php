<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T
 * @extends DescribedPredicate<T>
 */
final class OrPredicate extends DescribedPredicate
{
    /**
     * @param DescribedPredicate<T> $first
     * @param DescribedPredicate<T> $second
     */
    public function __construct(
        private readonly DescribedPredicate $first,
        private readonly DescribedPredicate $second,
    ) {
        parent::__construct($first->getDescription() . ' or ' . $second->getDescription());
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return $this->first->test($input) || $this->second->test($input);
    }
}
