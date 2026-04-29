<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Decision flag for what to do when a rule's `should()` clause evaluates over
 * an empty input set. Mirrors `lang/AllowEmptyShould.java`.
 *
 * The default is `DISALLOW` — empty inputs raise a violation. This catches the
 * "filtering for a non-existing namespace silently passes the rule" trap.
 * Users opt in to `ALLOW` per-rule via `ArchRule::allowEmptyShould(true)` or
 * project-wide via the `archRule.failOnEmptyShould` configuration property.
 */
enum AllowEmptyShould: string
{
    case ALLOW = 'ALLOW';
    case DISALLOW = 'DISALLOW';

    public static function fromBoolean(bool $allowEmptyShould): self
    {
        return $allowEmptyShould ? self::ALLOW : self::DISALLOW;
    }

    public function isAllowed(): bool
    {
        return $this === self::ALLOW;
    }
}
