<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * Aggregating condition: counts items as they pass through `check()` and emits
 * a single event in `finish()` based on whether the count matches the
 * supplied predicate. Mirrors Java's anonymous condition behind
 * `ClassesShould.containNumberOfElements(predicate)`.
 *
 * Useful for "the API surface should contain exactly 7 public classes" rules.
 *
 * @internal
 * @template T
 * @extends ArchCondition<T>
 */
final class ContainNumberOfElementsCondition extends ArchCondition
{
    private int $count = 0;

    /**
     * @param DescribedPredicate<int> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
    ) {
        parent::__construct('contain number of elements ' . $predicate->getDescription());
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $this->count = 0;
    }

    #[\Override]
    public function acceptsEmptyInput(): bool
    {
        return true;
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $this->count++;
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        if (($this->predicate)($this->count)) {
            $events->add(SimpleConditionEvent::satisfied(
                $this->count,
                sprintf('there is/are %d element(s)', $this->count),
            ));
        } else {
            $events->add(SimpleConditionEvent::violated(
                $this->count,
                sprintf('there is/are %d element(s)', $this->count),
            ));
        }
    }
}
