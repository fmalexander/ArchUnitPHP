<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Lang\Internal\FilteredConditionEvent;

/**
 * The outcome of running an `ArchRule` against a `PhpClasses` collection.
 * Holds the produced events, the rule description (for failure rendering),
 * and metadata controlling how empty inputs are treated. Mirrors
 * `lang/EvaluationResult.java`.
 */
final readonly class EvaluationResult
{
    public function __construct(
        public string $ruleDescription,
        public Priority $priority,
        public ConditionEvents $events,
        public AllowEmptyShould $allowEmptyShould,
        public bool $inputWasEmpty,
    ) {
    }

    public function getFailureReport(): FailureReport
    {
        $lines = [];
        foreach ($this->events->getViolating() as $event) {
            foreach ($event->getDescriptionLines() as $line) {
                $lines[] = $line;
            }
        }
        if ($this->inputWasEmpty && !$this->allowEmptyShould->isAllowed()) {
            $lines[] = sprintf(
                "rule '%s' was evaluated against an empty input set; this typically indicates a bug in the rule's that-clause",
                $this->ruleDescription,
            );
        }
        return new FailureReport($this->ruleDescription, $this->priority, new FailureMessages($lines));
    }

    public function hasViolation(): bool
    {
        if ($this->events->containViolation()) {
            return true;
        }
        return $this->inputWasEmpty && !$this->allowEmptyShould->isAllowed();
    }

    /**
     * @template T
     * @param ViolationHandler<T> $handler
     */
    public function handleViolations(ViolationHandler $handler): void
    {
        foreach ($this->events->getViolating() as $event) {
            /** @var list<T> $objects */
            $objects = $event->getCorrespondingObjects();
            $handler->handle(
                $objects,
                implode("\n", $event->getDescriptionLines()),
            );
        }
    }

    /**
     * Returns a new `EvaluationResult` whose violation events have been
     * passed through `$linePredicate`. Each violation's description lines
     * are filtered to only those returning `true`; events left with no
     * matching lines are dropped from the result. Mirrors
     * `EvaluationResult::filterDescriptionsMatching` in Java — the basis for
     * future `.archunit-ignore` integrations and for any user-side line
     * filtering before rendering a `FailureReport`.
     *
     * Satisfaction events are passed through unchanged (the line filter is
     * a violation-side concept). The result preserves the same rule
     * description, priority, and `allowEmptyShould` decision as `$this`.
     *
     * @param callable(string): bool $linePredicate
     */
    public function filterDescriptionsMatching(callable $linePredicate): self
    {
        $filtered = new ConditionEvents();
        foreach ($this->events->getEvents() as $event) {
            if (!$event->isViolation()) {
                $filtered->add($event);
                continue;
            }
            $wrapped = new FilteredConditionEvent($event, $linePredicate);
            if ($wrapped->isViolation()) {
                $filtered->add($wrapped);
            }
        }
        return new self(
            $this->ruleDescription,
            $this->priority,
            $filtered,
            $this->allowEmptyShould,
            $this->inputWasEmpty,
        );
    }
}
