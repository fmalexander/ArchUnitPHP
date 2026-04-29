<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

/**
 * Returned after a `that()->...` predicate clause on the members subject.
 */
interface GivenMembersConjunction
{
    public function and(): MembersThat;

    public function or(): MembersThat;

    public function should(): MembersShould;
}
