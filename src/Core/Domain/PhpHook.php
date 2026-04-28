<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;

/**
 * A PHP 8.4 property hook (`get` / `set` block on a property).
 *
 * Phase A captures hook *presence* and source location only — body access edges
 * inside hook bodies are not traversed. Phase B (or later) may extend this to
 * track accesses originating from inside a hook body.
 */
enum PhpHookKind: string
{
    case GET = 'get';
    case SET = 'set';
}

final readonly class PhpHook implements HasSourceCodeLocation
{
    public function __construct(
        public PhpHookKind $kind,
        public SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    public function getKind(): PhpHookKind
    {
        return $this->kind;
    }

    #[\Override]
    public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }
}
