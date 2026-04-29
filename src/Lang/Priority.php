<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Severity hint for an `ArchRule`. Mirrors `lang/Priority.java`.
 *
 * The level itself doesn't change rule semantics — `check()` either passes or
 * throws — but the value is included in failure-message rendering and is read
 * by future ViolationHandler implementations and PHPUnit-extension reporters
 * (Phase C).
 */
enum Priority: string
{
    case HIGH = 'HIGH';
    case MEDIUM = 'MEDIUM';
    case LOW = 'LOW';

    public function asString(): string
    {
        return $this->value;
    }
}
