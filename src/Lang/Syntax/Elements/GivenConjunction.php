<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;

/**
 * Returned after a generic `that(predicate)` call. Allows chaining further
 * predicates with `and()` / `or()`, then transitioning to the should-side.
 *
 * @template T
 */
interface GivenConjunction
{
    /**
     * @param DescribedPredicate<T> $predicate
     * @return GivenConjunction<T>
     */
    public function and(DescribedPredicate $predicate): self;

    /**
     * @param DescribedPredicate<T> $predicate
     * @return GivenConjunction<T>
     */
    public function or(DescribedPredicate $predicate): self;

    /**
     * @param ArchCondition<T> $condition
     */
    public function should(ArchCondition $condition): ArchRule;
}
