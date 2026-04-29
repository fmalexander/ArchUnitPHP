<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Lang\ArchRule;

/**
 * Returned after every `should()->...` clause on the members subject.
 */
interface MembersShouldConjunction extends ArchRule
{
    public function andShould(): MembersShould;

    public function orShould(): MembersShould;
}
