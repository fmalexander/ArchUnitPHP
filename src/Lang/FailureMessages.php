<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * The formatted violation lines from an evaluation, plus a header summarizing
 * the violation count. Used by `FailureReport::toString()` to produce the
 * message bodies seen in failed assertions. Mirrors `lang/FailureMessages.java`.
 */
final class FailureMessages
{
    /**
     * @param list<string> $lines
     */
    public function __construct(
        public readonly array $lines,
    ) {
    }

    public function getInformationAboutNumberOfViolations(): string
    {
        $count = count($this->lines);
        return $count === 1 ? '(1 time)' : sprintf('(%d times)', $count);
    }

    /**
     * @return list<string>
     */
    public function getLines(): array
    {
        return $this->lines;
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }
}
