<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;

/**
 * Backing for `ArchRuleDefinition::priority(...)`. Re-exposes the rule
 * factories with a priority-prefixed binding. Mirrors Java's
 * `ArchRuleDefinition.Creator`.
 *
 * @internal
 */
final class Creator
{
    public function __construct(
        public readonly Priority $priority,
    ) {
    }

    public function classes(): GivenClasses
    {
        return new GivenClassesInternal(ClassesTransformers::classes(), $this->priority);
    }

    public function noClasses(): GivenClasses
    {
        return new GivenClassesInternal(ClassesTransformers::classes(), $this->priority, negateConditions: true);
    }
}
