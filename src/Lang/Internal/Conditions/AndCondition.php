<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvent;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * `A and B` — both conditions must pass for an item. Mirrors
 * `lang/conditions/AndCondition.java`.
 *
 * Each item is checked against both conditions; we then aggregate per-item:
 * if either side recorded a violation for the item, the composite emits one
 * combined violation event. This matches Java's behavior — even though both
 * sides may have produced multiple per-item events, the user sees one
 * "Foo did not satisfy: <left>; <right>".
 *
 * @template T
 * @extends ArchCondition<T>
 */
final class AndCondition extends ArchCondition
{
    /**
     * @param ArchCondition<T> $left
     * @param ArchCondition<T> $right
     */
    public function __construct(
        private readonly ArchCondition $left,
        private readonly ArchCondition $right,
    ) {
        parent::__construct(sprintf('%s and %s', $left->getDescription(), $right->getDescription()));
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $items = is_array($allObjectsToTest) ? $allObjectsToTest : iterator_to_array($allObjectsToTest, false);
        $this->left->init($items);
        $this->right->init($items);
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $leftEvents = new ConditionEvents();
        $rightEvents = new ConditionEvents();
        $this->left->check($item, $leftEvents);
        $this->right->check($item, $rightEvents);
        $this->emitJoinedViolations($item, $leftEvents, $rightEvents, $events);
    }

    #[\Override]
    public function acceptsEmptyInput(): bool
    {
        return $this->left->acceptsEmptyInput() || $this->right->acceptsEmptyInput();
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        // Per-item finalization happens in check(); the global finish hooks
        // run once each so subclasses (e.g. ContainsOnly) can flush.
        $finishLeft = new ConditionEvents();
        $finishRight = new ConditionEvents();
        $this->left->finish($finishLeft);
        $this->right->finish($finishRight);
        foreach ($finishLeft->getViolating() as $event) {
            $events->add($event);
        }
        foreach ($finishRight->getViolating() as $event) {
            $events->add($event);
        }
    }

    private function emitJoinedViolations(mixed $item, ConditionEvents $left, ConditionEvents $right, ConditionEvents $into): void
    {
        $leftViolations = $left->getViolating();
        $rightViolations = $right->getViolating();
        if ($leftViolations === [] && $rightViolations === []) {
            return;
        }
        $messages = array_merge(
            self::messagesOf($leftViolations),
            self::messagesOf($rightViolations),
        );
        $into->add(SimpleConditionEvent::violated($item, implode('; ', $messages)));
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
