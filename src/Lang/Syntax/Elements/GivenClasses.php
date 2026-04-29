<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

/**
 * Entry point returned by `ArchRuleDefinition::classes()` / `noClasses()`.
 *
 * Java's `GivenClasses extends GivenObjects<JavaClass>` introduces a no-arg
 * `that()` covariantly overriding the predicate-typed one. PHP has no
 * method overloading, so the typed builders (`GivenClasses` /
 * `GivenMethods` / …) are *separate* from the generic `GivenObjects<T>`
 * (which is what `ArchRuleDefinition::all(transformer)` returns). Both
 * paths reach an `ArchRule` — they just differ in which DSL surface they
 * expose.
 */
interface GivenClasses
{
    /**
     * Begin the predicate side: `classes()->that()->...`.
     */
    public function that(): ClassesThat;

    /**
     * Begin the should-side without a `that()` filter: `classes()->should()->...`.
     */
    public function should(): ClassesShould;
}
