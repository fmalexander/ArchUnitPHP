<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Mutable, append-only collection of `ConditionEvent`s gathered while a
 * condition checks each item. Mirrors `lang/ConditionEvents.java`.
 *
 * The collection itself is the side-channel between an `ArchCondition`'s
 * `check()` callback and the rule's eventual `EvaluationResult` — conditions
 * `add()` events rather than returning them, because a single `check()` call
 * may produce zero, one, or many.
 */
final class ConditionEvents
{
    /** @var list<ConditionEvent> */
    private array $events = [];

    public function add(ConditionEvent $event): void
    {
        $this->events[] = $event;
    }

    /**
     * @return list<ConditionEvent>
     */
    public function getViolating(): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (ConditionEvent $e): bool => $e->isViolation(),
        ));
    }

    /**
     * @return list<ConditionEvent>
     */
    public function getAllowed(): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (ConditionEvent $e): bool => !$e->isViolation(),
        ));
    }

    /**
     * @return list<ConditionEvent>
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    public function containViolation(): bool
    {
        foreach ($this->events as $event) {
            if ($event->isViolation()) {
                return true;
            }
        }
        return false;
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }
}
