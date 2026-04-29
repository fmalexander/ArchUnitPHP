<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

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
}
