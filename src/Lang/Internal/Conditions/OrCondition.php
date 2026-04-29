<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvent;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * `A or B` — at least one side must pass for an item. Mirrors
 * `lang/conditions/OrCondition.java`.
 *
 * If either side records *no* violations for the item, the item passes.
 * Only when *both* sides register violations does the composite emit one
 * joined violation event.
 *
 * @template T
 * @extends ArchCondition<T>
 */
final class OrCondition extends ArchCondition
{
    /**
     * @param ArchCondition<T> $left
     * @param ArchCondition<T> $right
     */
    public function __construct(
        private readonly ArchCondition $left,
        private readonly ArchCondition $right,
    ) {
        parent::__construct(sprintf('%s or %s', $left->getDescription(), $right->getDescription()));
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $items = is_array($allObjectsToTest) ? $allObjectsToTest : iterator_to_array($allObjectsToTest, false);
        $this->left->init($items);
        $this->right->init($items);
    }

    #[\Override]
    public function acceptsEmptyInput(): bool
    {
        return $this->left->acceptsEmptyInput() || $this->right->acceptsEmptyInput();
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $leftEvents = new ConditionEvents();
        $rightEvents = new ConditionEvents();
        $this->left->check($item, $leftEvents);
        $this->right->check($item, $rightEvents);
        if (!$leftEvents->containViolation() || !$rightEvents->containViolation()) {
            return;
        }
        $messages = array_merge(
            self::messagesOf($leftEvents->getViolating()),
            self::messagesOf($rightEvents->getViolating()),
        );
        $events->add(SimpleConditionEvent::violated($item, implode('; ', $messages)));
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        $finishLeft = new ConditionEvents();
        $finishRight = new ConditionEvents();
        $this->left->finish($finishLeft);
        $this->right->finish($finishRight);
        if ($finishLeft->containViolation() && $finishRight->containViolation()) {
            $messages = array_merge(
                self::messagesOf($finishLeft->getViolating()),
                self::messagesOf($finishRight->getViolating()),
            );
            $events->add(SimpleConditionEvent::violatedMany([], implode('; ', $messages)));
        }
    }

    /**
     * @param list<ConditionEvent> $events
     * @return list<string>
     */
    private static function messagesOf(array $events): array
    {
        $lines = [];
        foreach ($events as $event) {
            foreach ($event->getDescriptionLines() as $line) {
                $lines[] = $line;
            }
        }
        return $lines;
    }
}
