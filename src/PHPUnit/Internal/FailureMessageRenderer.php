<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit\Internal;

use ArchUnitPhp\Lang\EvaluationResult;

/**
 * Formats an `EvaluationResult` as the message body for a PHPUnit
 * `AssertionFailedError`. Currently delegates to `FailureReport::toString()`,
 * which already produces:
 *
 *   Architecture Violation [Priority: MEDIUM] - Rule '<description>' was violated (N times):
 *   <line 1>
 *   <line 2>
 *   ...
 *
 * Each violation line carries the originating source location (file + line) as
 * appended to its description by `lang/Conditions/`. Kept as a separate class
 * (not inlined into `ArchTestCase`) so future formatting improvements (ANSI
 * coloring, line-numbering, link-emit for IDEs) have one place to land.
 *
 * @internal
 */
final class FailureMessageRenderer
{
    public static function render(EvaluationResult $result): string
    {
        return $result->getFailureReport()->toString();
    }
}
