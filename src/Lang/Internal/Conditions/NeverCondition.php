<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;

/**
 * `not(condition)` — inverts the violation/satisfaction sense of every event
 * the inner condition produces. Mirrors `lang/conditions/NeverCondition.java`.
 *
 * @template T
 * @extends ArchCondition<T>
 */
final class NeverCondition extends ArchCondition
{
    /**
     * @param ArchCondition<T> $inner
     */
    public function __construct(
        private readonly ArchCondition $inner,
    ) {
        parent::__construct(sprintf('not %s', $inner->getDescription()));
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $this->inner->init($allObjectsToTest);
    }

    #[\Override]
    public function acceptsEmptyInput(): bool
    {
        return $this->inner->acceptsEmptyInput();
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $captured = new ConditionEvents();
        $this->inner->check($item, $captured);
        foreach ($captured->getEvents() as $event) {
            $events->add($event->invert());
        }
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        $captured = new ConditionEvents();
        $this->inner->finish($captured);
        foreach ($captured->getEvents() as $event) {
            $events->add($event->invert());
        }
    }
}
