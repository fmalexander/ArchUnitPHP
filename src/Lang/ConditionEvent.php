<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * One observation produced while a condition checks an item. Either a violation
 * (the item failed the rule) or a satisfaction (it passed). Mirrors
 * `lang/ConditionEvent.java`.
 *
 * `invert()` swaps the violation/satisfaction sense and is what `NeverCondition`
 * uses to negate a condition.
 */
interface ConditionEvent
{
    public function isViolation(): bool;

    public function invert(): self;

    /**
     * One human-readable line per "fact" carried by the event. Joined with
     * newlines for failure-report rendering.
     *
     * @return list<string>
     */
    public function getDescriptionLines(): array;

    /**
     * The objects involved in this event — typically a single domain item
     * (e.g., the `PhpClassLike` that was checked), but conditions that
     * aggregate facts may attach more than one.
     *
     * @return list<mixed>
     */
    public function getCorrespondingObjects(): array;
}
