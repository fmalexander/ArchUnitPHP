<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Renders the violation findings of an `EvaluationResult` as a string suitable
 * for an assertion failure message. Mirrors `lang/FailureReport.java`.
 *
 * Format:
 *   Architecture Violation [Priority: MEDIUM] - Rule '<rule description>' was violated (<n> times):
 *   <line 1>
 *   <line 2>
 *   ...
 */
final readonly class FailureReport
{
    public function __construct(
        public string $ruleDescription,
        public Priority $priority,
        public FailureMessages $messages,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->messages->isEmpty();
    }

    /**
     * @return list<string>
     */
    public function getDetails(): array
    {
        return $this->messages->getLines();
    }

    public function toString(): string
    {
        if ($this->isEmpty()) {
            return sprintf(
                "Rule '%s' was satisfied",
                $this->ruleDescription,
            );
        }
        $header = sprintf(
            "Architecture Violation [Priority: %s] - Rule '%s' was violated %s",
            $this->priority->asString(),
            $this->ruleDescription,
            $this->messages->getInformationAboutNumberOfViolations(),
        );
        return $header . "\n" . implode("\n", $this->messages->getLines());
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
