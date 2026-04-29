<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Base\ArchUnitException;

/**
 * Thrown by `ArchRule::check()` when the produced `EvaluationResult` has any
 * violations. The full failure message comes from `FailureReport::toString()`.
 *
 * Phase C's PHPUnit extension catches this and renders it as a normal test
 * failure; outside PHPUnit, callers can catch it directly.
 */
final class ArchRuleViolationException extends ArchUnitException
{
    public function __construct(
        public readonly FailureReport $failureReport,
    ) {
        parent::__construct($failureReport->toString());
    }
}
