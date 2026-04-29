<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesShouldConjunction;
use ArchUnitPhp\Lang\Syntax\Elements\OnlyBeAccessedClause;

/**
 * Concrete `OnlyBeAccessedClause`. Produced by
 * `ClassesShouldInternal::onlyBeAccessed()`. Each terminal feeds the
 * appropriate `ArchConditions` factory and appends the resulting condition
 * through the should-side builder.
 *
 * @internal
 */
final class OnlyBeAccessedClauseInternal implements OnlyBeAccessedClause
{
    public function __construct(
        private readonly ClassesShouldInternal $classesShould,
    ) {
    }

    #[\Override]
    public function byClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction
    {
        return $this->classesShould->byCondition(
            ArchConditions::onlyBeAccessedByClassesThat($predicate),
        );
    }

    #[\Override]
    public function byMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction
    {
        return $this->classesShould->byCondition(
            ArchConditions::onlyBeAccessedByMethodsThatClass($predicate),
        );
    }
}
