<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax;

use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;
use ArchUnitPhp\Lang\Syntax\Internal\Creator;

/**
 * Public DSL entry-point facade. Mirrors `lang/syntax/ArchRuleDefinition.java`.
 *
 * Phase B Session 1 ships the classes-subject entry points (`classes()` /
 * `noClasses()`); members / methods / fields / codeUnits / constructors land
 * in Session 2.
 *
 * Usage:
 *
 *     use ArchUnitPhp\Lang\Syntax\ArchRuleDefinition as A;
 *
 *     $rule = A::classes()->that()->resideInANamespace('App\\Api\\..')
 *         ->should()->bePublic();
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

    public static function classes(): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->classes();
    }

    public static function noClasses(): GivenClasses
    {
        return self::priority(Priority::MEDIUM)->noClasses();
    }
}
