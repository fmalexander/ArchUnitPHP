<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Dependency;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "only depend on classes that <predicate>" — every dependency must satisfy
 * the predicate; any non-matching dependency is a violation. Mirrors
 * `lang/conditions/AllDependenciesCondition.java`'s only-mode.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class OnlyDependencyCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        string $verb = 'only depend on classes that',
    ) {
        parent::__construct(sprintf('%s %s', $verb, $predicate->getDescription()));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $had = false;
        foreach ($item->getDirectDependenciesFromSelf() as $dep) {
            $had = true;
            $target = $dep->getTargetClass();
            if ($this->predicate->test($target)) {
                $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                    'Class <%s> depends on <%s>',
                    $item->getFullName(),
                    $target->getFullName(),
                )));
                continue;
            }
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> depends on <%s> in %s, which does not %s',
                $item->getFullName(),
                $target->getFullName(),
                $dep->getSourceCodeLocation(),
                $this->predicate->getDescription(),
            )));
        }
        if (!$had) {
            $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                'Class <%s> has no outgoing dependencies',
                $item->getFullName(),
            )));
        }
    }
}
