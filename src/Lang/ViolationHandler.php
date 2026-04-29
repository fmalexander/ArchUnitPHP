<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Callback shape for `EvaluationResult::handleViolations(...)`. Receives the
 * objects participating in each violation event plus the formatted message.
 * Mirrors `lang/ViolationHandler.java` minus generics.
 *
 * @template T
 */
interface ViolationHandler
{
    /**
     * @param list<T> $violatingObjects
     */
    public function handle(array $violatingObjects, string $message): void;
}
