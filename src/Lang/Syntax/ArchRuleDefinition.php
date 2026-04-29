<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax;

use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;
use ArchUnitPhp\Lang\Syntax\Elements\GivenFields;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMembers;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMethods;
use ArchUnitPhp\Lang\Syntax\Elements\GivenObjects;
use ArchUnitPhp\Lang\Syntax\Internal\Creator;

/**
 * Public DSL entry-point facade. Mirrors `lang/syntax/ArchRuleDefinition.java`.
 *
 * Phase B Session 2 adds the member/method/field/codeUnit/constructor
 * subjects on top of Session 1's classes-only surface.
 *
 * Usage:
 *
 *     use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
 *
 *     $rule = A::classes()->that()->resideInANamespace('App\\Api\\..')
 *         ->should()->bePublic();
 *
 *     $rule = A::methods()->that()->areAnnotatedWith(Test::class)
 *         ->should()->bePublic();
 *
 *     $rule = A::fields()->that()->areStatic()
 *         ->should()->beFinal();
 *
 *     $rule->check($importedClasses);
 */
final class ArchRuleDefinition
{
    private function __construct()
    {
    }

    public static function priority(Priority $priority): Creator
    {
        return new Creator($priority);
    }

    // ------------------------------------------------------------ classes

    public static function classes(): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->classes();
    }

    public static function noClasses(): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->noClasses();
    }

    // ------------------------------------------------------------ members

    public static function members(): GivenMembers
    {
        return self::priority(Priority::MEDIUM)->members();
    }

    public static function noMembers(): GivenMembers
    {
        return self::priority(Priority::MEDIUM)->noMembers();
    }

    // ------------------------------------------------------------ methods

    public static function methods(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->methods();
    }

    public static function noMethods(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->noMethods();
    }

    // ------------------------------------------------------------ fields / properties

    public static function fields(): GivenFields
    {
        return self::priority(Priority::MEDIUM)->fields();
    }

    public static function noFields(): GivenFields
    {
        return self::priority(Priority::MEDIUM)->noFields();
    }

    /** PHP-vocabulary alias for `fields()`. */
    public static function properties(): GivenFields
    {
        return self::fields();
    }

    /** PHP-vocabulary alias for `noFields()`. */
    public static function noProperties(): GivenFields
    {
        return self::noFields();
    }

    // ------------------------------------------------------------ code-units / constructors

    public static function codeUnits(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->codeUnits();
    }

    public static function noCodeUnits(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->noCodeUnits();
    }

    public static function constructors(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->constructors();
    }

    public static function noConstructors(): GivenMethods
    {
        return self::priority(Priority::MEDIUM)->noConstructors();
    }

    // ------------------------------------------------------------ raw / single-class

    /**
     * Generic raw entry-point — drive a rule with a custom transformer.
     * Mirrors `ArchRuleDefinition::all(transformer)` in Java.
     *
     * @template T
     * @param ClassesTransformer<T> $transformer
     * @return GivenObjects<T>
     */
    public static function all(ClassesTransformer $transformer): GivenObjects
    {
        return self::priority(Priority::MEDIUM)->all($transformer);
    }

    /**
     * `all()` with the should-clause inverted. Mirrors
     * `ArchRuleDefinition::no(transformer)` in Java.
     *
     * @template T
     * @param ClassesTransformer<T> $transformer
     * @return GivenObjects<T>
     */
    public static function no(ClassesTransformer $transformer): GivenObjects
    {
        return self::priority(Priority::MEDIUM)->no($transformer);
    }

    /**
     * Single-class filter by FQCN. `theClass('App\\Foo')` is equivalent to
     * `classes().that().haveFullyQualifiedName('App\\Foo')`. Mirrors
     * `ArchRuleDefinition::theClass(String)`.
     */
    public static function theClass(string $fqcn): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->theClass($fqcn);
    }

    /**
     * `theClass()` with the should-clause inverted. Mirrors
     * `ArchRuleDefinition::noClass(String)`.
     */
    public static function noClass(string $fqcn): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->noClass($fqcn);
    }
}
