<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

/**
 * Entry point returned by `ArchRuleDefinition::methods()` / `noMethods()` and
 * also by `codeUnits()` / `constructors()` since PHP doesn't structurally
 * separate those (a constructor is just a method named `__construct`).
 */
interface GivenMethods
{
    public function that(): MethodsThat;

    public function should(): MethodsShould;
}
