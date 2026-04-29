<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;

/**
 * Returned by `ClassesShould::onlyBeAccessed()`. Each terminal narrows the
 * "accessing class" filter and resumes the rule chain with a
 * `ClassesShouldConjunction`.
 *
 * Mirrors Java's `OnlyBeAccessedSpecification<ClassesShouldConjunction>`,
 * flattened from a generic interface to a single PHP type — Java needs the
 * generic to thread `<TARGET extends AccessTarget>`, PHP doesn't.
 *
 * **Deviation from Java**: dropped the `byClassesThat()` (no-arg) chain-builder
 * form. Java threads `<RESULT>` through `ClassesThat<RESULT>` so a chain ends
 * back at the conjunction; PHP's interface system doesn't carry the generic
 * parameter at runtime, and a parallel non-templated proxy interface would
 * duplicate ~80 method signatures for marginal payoff. The single-shot
 * `byClassesThat(DescribedPredicate)` form covers every Java test scenario —
 * users compose multi-clause predicates with `DescribedPredicate::and/or`
 * before passing them in.
 *
 * Drops `byAnyPackage(String...)` for the same reason: the predicate-form
 * `byClassesThat(PhpClassLikePredicates::resideInAnyNamespace(...))` is one
 * line longer and removes a special case.
 */
interface OnlyBeAccessedClause
{
    /**
     * "only be accessed by classes that <predicate>" — every access reaching
     * this class must originate from a class matching the predicate.
     *
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function byClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * "only be accessed by methods that <predicate>" — every access reaching
     * this class must originate from a method matching the predicate. Class-
     * level edges (extends, implements, attribute usage) are ignored — they
     * have no method origin.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function byMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction;
}
