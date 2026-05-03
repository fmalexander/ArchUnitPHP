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
 * "depend on classes that <predicate>" — passes when *any* of the input
 * class's `getDirectDependenciesFromSelf()` lands on a class matching the
 * predicate. Mirrors `lang/conditions/AnyDependencyCondition.java`.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class AnyDependencyCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        string $verb = 'depend on classes that',
    ) {
        parent::__construct(sprintf('%s %s', $verb, $predicate->getDescription()));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $matched = false;
        foreach ($item->getDirectDependenciesFromSelf() as $dep) {
            $target = $dep->getTargetClass();
            if ($this->predicate->test($target)) {
                $matched = true;
                $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                    'Class <%s> depends on <%s> in %s',
                    $item->getFullName(),
                    $target->getFullName(),
                    $dep->getSourceCodeLocation(),
                )));
            }
        }
        if (!$matched) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> does not depend on any class that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
