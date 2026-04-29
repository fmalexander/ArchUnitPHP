<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal;

use ArchUnitPhp\Lang\ConditionEvent;

/**
 * Wraps a `ConditionEvent` with a description-line filter. Used by
 * `EvaluationResult::filterDescriptionsMatching()` to drop violation lines
 * that don't match a caller-supplied predicate (e.g., for ignore-pattern
 * filtering). Mirrors Java's `FilteredEvent`.
 *
 * Identity-preserving: `getCorrespondingObjects()` is forwarded to the wrapped
 * event so downstream consumers still see the original domain objects.
 *
 * `isViolation()` is true only if (a) the wrapped event was a violation and
 * (b) at least one of its description lines passes the filter — empty
 * filtered-line sets convert violations into no-ops, matching Java behavior.
 *
 * @internal
 */
final class FilteredConditionEvent implements ConditionEvent
{
    /** @var \Closure(string): bool */
    private readonly \Closure $linePredicate;

    /**
     * @param callable(string): bool $linePredicate
     */
    public function __construct(
        private readonly ConditionEvent $delegate,
        callable $linePredicate,
    ) {
        $this->linePredicate = \Closure::fromCallable($linePredicate);
    }

    #[\Override]
    public function isViolation(): bool
    {
        return $this->delegate->isViolation() && $this->getDescriptionLines() !== [];
    }

    #[\Override]
    public function invert(): ConditionEvent
    {
        return new self($this->delegate->invert(), $this->linePredicate);
    }

    #[\Override]
    public function getDescriptionLines(): array
    {
        $filtered = [];
        foreach ($this->delegate->getDescriptionLines() as $line) {
            if (($this->linePredicate)($line)) {
                $filtered[] = $line;
            }
        }
        return $filtered;
    }

    #[\Override]
    public function getCorrespondingObjects(): array
    {
        return $this->delegate->getCorrespondingObjects();
    }
}
