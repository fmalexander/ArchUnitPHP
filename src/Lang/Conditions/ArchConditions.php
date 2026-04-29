<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\Internal\Conditions\AnyDependencyCondition;
use ArchUnitPhp\Lang\Internal\Conditions\BeAccessedByCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ClassAccessesCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ConditionByPredicate;
use ArchUnitPhp\Lang\Internal\Conditions\MemberAccessedByClassesCondition;
use ArchUnitPhp\Lang\Internal\Conditions\MemberAccessedByMethodsCondition;
use ArchUnitPhp\Lang\Internal\Conditions\NeverCondition;
use ArchUnitPhp\Lang\Internal\Conditions\OnlyDependencyCondition;
use ArchUnitPhp\Lang\Internal\Conditions\TransitiveDependencyCondition;

/**
 * Static factory facade for class-level `ArchCondition`s. Mirrors
 * `lang/conditions/ArchConditions.java`. Phase B Session 1 ships the
 * dependency / access conjugates plus the predicate-lifted conditions used
 * by `ClassesShould`.
 *
 * Member-level conditions (`accessFieldsWhere`, `callMethodsThat`, …) land in
 * Session 2 alongside the member-subject DSL.
 */
final class ArchConditions
{
    private function __construct()
    {
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function dependOnClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new AnyDependencyCondition($predicate);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyDependOnClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new OnlyDependencyCondition($predicate);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function notDependOnClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return self::never(self::dependOnClassesThat($predicate));
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function transitivelyDependOnClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new TransitiveDependencyCondition($predicate);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function accessClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessesCondition($predicate, only: false);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyAccessClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessesCondition($predicate, only: true);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function notAccessClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return self::never(self::accessClassesThat($predicate));
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function beAccessedByClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new BeAccessedByCondition($predicate, only: false);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        return new BeAccessedByCondition($predicate, only: true);
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyHaveDependentClassesThat(DescribedPredicate $predicate): ArchCondition
    {
        // "depended on by" — synonym for `onlyBeAccessedByClassesThat` on the
        // class-level forward-dependency view (we use `getDirectDependenciesToSelf`).
        return new \ArchUnitPhp\Lang\Internal\Conditions\OnlyHaveDependentClassesCondition($predicate);
    }

    /**
     * Lift a `DescribedPredicate<T>` into an `ArchCondition<T>`. The condition
     * passes when the predicate holds and emits a violation describing the
     * predicate when it doesn't.
     *
     * @template T of object
     * @param DescribedPredicate<T> $predicate
     * @return ArchCondition<T>
     */
    public static function fromPredicate(DescribedPredicate $predicate, ?string $verbDescription = null): ArchCondition
    {
        return new ConditionByPredicate($predicate, $verbDescription ?? $predicate->getDescription());
    }

    /**
     * Negate any condition. Inverts every event the inner condition produces.
     *
     * @template T
     * @param ArchCondition<T> $condition
     * @return ArchCondition<T>
     */
    public static function never(ArchCondition $condition): ArchCondition
    {
        return new NeverCondition($condition);
    }

    // ============================================================ member-level

    /**
     * "be accessed by classes that <predicate>" — at least one access reaching
     * this member must originate from a class matching the predicate.
     *
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpMember>
     */
    public static function beAccessedByClassesThatMember(DescribedPredicate $predicate): ArchCondition
    {
        return new MemberAccessedByClassesCondition($predicate, only: false);
    }

    /**
     * "only be accessed by classes that <predicate>" — every access reaching
     * this member must originate from a class matching the predicate.
     *
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return ArchCondition<PhpMember>
     */
    public static function onlyBeAccessedByClassesThatMember(DescribedPredicate $predicate): ArchCondition
    {
        return new MemberAccessedByClassesCondition($predicate, only: true);
    }

    /**
     * "be accessed by methods that <predicate>".
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpMember>
     */
    public static function beAccessedByMethodsThat(DescribedPredicate $predicate): ArchCondition
    {
        return new MemberAccessedByMethodsCondition($predicate);
    }
}
