<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

/**
 * Entry point returned by `ArchRuleDefinition::members()` / `noMembers()`.
 *
 * Mirrors `lang/syntax/elements/GivenMembers.java`. See `GivenClasses` for
 * the rationale on why we don't formally extend `GivenObjects<T>`.
 */
interface GivenMembers
{
    public function that(): MembersThat;

    public function should(): MembersShould;
}
