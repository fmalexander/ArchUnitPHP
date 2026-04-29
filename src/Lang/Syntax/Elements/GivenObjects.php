<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;

/**
 * Generic builder root: returned by `ArchRuleDefinition::all()` /
 * `ArchRuleDefinition::no()`. Mirrors `lang/syntax/elements/GivenObjects.java`.
 *
 * The concrete subject builders (`GivenClasses` / `GivenMethods` / …) extend
 * this contract with subject-specific `that()` and `should()` overloads.
 *
 * @template T
 */
interface GivenObjects
{
    /**
     * Apply a raw predicate to filter the input set. The DSL prefers
     * type-safe `that()->...` chains, but `that(predicate)` remains as the
     * escape hatch for custom predicates.
     *
     * @param DescribedPredicate<T> $predicate
     * @return GivenConjunction<T>
     */
    public function that(DescribedPredicate $predicate): GivenConjunction;

    /**
     * Apply a raw condition. Same role as `that()` but for the should-side.
     *
     * @param ArchCondition<T> $condition
     */
    public function should(ArchCondition $condition): ArchRule;
}
