<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "only have dependent classes that <predicate>" — every class depending on
 * `$item` (via `getDirectDependenciesToSelf()`) must satisfy the predicate.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class OnlyHaveDependentClassesCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
    ) {
        parent::__construct(sprintf('only have dependent classes that %s', $predicate->getDescription()));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        foreach ($item->getDirectDependenciesToSelf() as $dep) {
            $origin = $dep->getOriginClass();
            if ($this->predicate->test($origin)) {
                $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                    'Class <%s> is depended on by <%s>',
                    $item->getFullName(),
                    $origin->getFullName(),
                )));
                continue;
            }
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> is depended on by <%s> in %s, which does not %s',
                $item->getFullName(),
                $origin->getFullName(),
                $dep->getSourceCodeLocation(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
