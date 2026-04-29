<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "transitively depend on classes that <predicate>" — succeeds when the
 * target is reachable via any chain of `getDirectDependenciesFromSelf()`
 * walks. Mirrors `lang/conditions/TransitiveDependencyCondition.java`.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class TransitiveDependencyCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
    ) {
        parent::__construct(sprintf('transitively depend on classes that %s', $predicate->getDescription()));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        foreach ($item->getTransitiveDependenciesFromSelf() as $dep) {
            $target = $dep->getTargetClass();
            if ($this->predicate->test($target)) {
                $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                    'Class <%s> transitively depends on <%s>',
                    $item->getFullName(),
                    $target->getFullName(),
                )));
                return;
            }
        }
        $events->add(SimpleConditionEvent::violated($item, sprintf(
            'Class <%s> does not transitively depend on any class that %s',
            $item->getFullName(),
            $this->predicate->getDescription(),
        )));
    }
}
