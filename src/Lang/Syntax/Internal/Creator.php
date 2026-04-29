<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;
use ArchUnitPhp\Lang\Syntax\Elements\GivenFields;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMembers;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMethods;
use ArchUnitPhp\Lang\Syntax\Elements\GivenObjects;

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

    /**
     * Generic raw entry-point. Lets users plug in a custom transformer and
     * compose rules directly via `that(predicate)->should(condition)`. Mirrors
     * Java's `ArchRuleDefinition::all(transformer)`.
     *
     * @template T
     * @param ClassesTransformer<T> $transformer
     * @return GivenObjects<T>
     */
    public function all(ClassesTransformer $transformer): GivenObjects
    {
        return new GivenObjectsInternal($transformer, $this->priority);
    }

    /**
     * Like `all()` but inverts the should-clause. Mirrors Java's
     * `ArchRuleDefinition::no(transformer)`.
     *
     * @template T
     * @param ClassesTransformer<T> $transformer
     * @return GivenObjects<T>
     */
    public function no(ClassesTransformer $transformer): GivenObjects
    {
        return new GivenObjectsInternal($transformer, $this->priority, negateConditions: true);
    }

    /**
     * Filter to a single class by FQCN. Mirrors Java's
     * `ArchRuleDefinition::theClass(String|Class)`. Returns the same
     * `GivenClasses` shape as `classes()` with a pre-applied
     * single-class predicate — failure messages still render via the
     * plural pipeline; the singular wording is cosmetic and not modeled
     * separately in PHP.
     */
    public function theClass(string $fqcn): GivenClasses
    {
        return new GivenClassesInternal(
            ClassesTransformers::classes()->that(PhpClassLikePredicates::equivalentTo($fqcn)),
            $this->priority,
        );
    }

    /**
     * `theClass(...)` with the should-clause inverted. Mirrors Java's
     * `ArchRuleDefinition::noClass(String|Class)`.
     */
    public function noClass(string $fqcn): GivenClasses
    {
        return new GivenClassesInternal(
            ClassesTransformers::classes()->that(PhpClassLikePredicates::equivalentTo($fqcn)),
            $this->priority,
            negateConditions: true,
        );
    }
}
