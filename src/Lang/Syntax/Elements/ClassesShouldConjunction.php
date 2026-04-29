<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Lang\ArchRule;

/**
 * Returned after every `should()->...` clause on the classes subject. Behaves
 * as an `ArchRule` (terminal) and lets callers chain further conditions via
 * `andShould()` / `orShould()`.
 */
interface ClassesShouldConjunction extends ArchRule
{
    /**
     * Conjoin another should-clause: `should()->bePublic().andShould()->beFinal()`.
     */
    public function andShould(): ClassesShould;

    /**
     * Disjoin another should-clause: `should()->...orShould()->...`.
     */
    public function orShould(): ClassesShould;
}
