<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;
use ArchUnitPhp\Lang\Syntax\Elements\GivenFields;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMembers;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMethods;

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

    public function members(): GivenMembers
    {
        return new GivenMembersInternal(ClassesTransformers::members(), $this->priority);
    }

    public function noMembers(): GivenMembers
    {
        return new GivenMembersInternal(ClassesTransformers::members(), $this->priority, negateConditions: true);
    }

    public function methods(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::methods(), $this->priority);
    }

    public function noMethods(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::methods(), $this->priority, negateConditions: true);
    }

    public function fields(): GivenFields
    {
        return new GivenFieldsInternal(ClassesTransformers::fields(), $this->priority);
    }

    public function noFields(): GivenFields
    {
        return new GivenFieldsInternal(ClassesTransformers::fields(), $this->priority, negateConditions: true);
    }

    public function codeUnits(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::codeUnits(), $this->priority);
    }

    public function noCodeUnits(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::codeUnits(), $this->priority, negateConditions: true);
    }

    public function constructors(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::constructors(), $this->priority);
    }

    public function noConstructors(): GivenMethods
    {
        return new GivenMethodsInternal(ClassesTransformers::constructors(), $this->priority, negateConditions: true);
    }
}
