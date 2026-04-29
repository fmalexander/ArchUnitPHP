<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

/**
 * Returned after a `that()->...` predicate clause on the classes subject.
 * `and()` / `or()` chain in another predicate; `should()` transitions to the
 * condition side.
 */
interface GivenClassesConjunction
{
    /**
     * Chain another predicate, AND-conjunction.
     */
    public function and(): ClassesThat;

    /**
     * Chain another predicate, OR-conjunction.
     */
    public function or(): ClassesThat;

    public function should(): ClassesShould;
}
