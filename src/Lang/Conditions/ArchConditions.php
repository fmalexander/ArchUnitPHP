<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpConstant;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\Internal\Conditions\AnyDependencyCondition;
use ArchUnitPhp\Lang\Internal\Conditions\BeAccessedByCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ClassAccessedByMethodsCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ClassAccessesCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ClassAccessTargetCondition;
use ArchUnitPhp\Lang\Internal\Conditions\ConditionByPredicate;
use ArchUnitPhp\Lang\Internal\Conditions\ContainNumberOfElementsCondition;
use ArchUnitPhp\Lang\Internal\Conditions\MemberAccessedByClassesCondition;
use ArchUnitPhp\Lang\Internal\Conditions\MemberAccessedByMethodsCondition;
use ArchUnitPhp\Lang\Internal\Conditions\NeverCondition;
use ArchUnitPhp\Lang\Internal\Conditions\OnlyDependencyCondition;
use ArchUnitPhp\Lang\Internal\Conditions\OnlyHaveDependentClassesCondition;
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
        return new OnlyHaveDependentClassesCondition($predicate);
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

    /**
     * "contain number of elements <predicate>" — the rule's input set, after
     * the transformer + that-clause have run, must satisfy the predicate when
     * applied to its size. Useful for "at most 7 public classes" caps and
     * count-of-zero rules. Mirrors `ArchConditions.containNumberOfElements`.
     *
     * The condition self-flags `acceptsEmptyInput()`, so a count of zero is
     * a valid evaluation outcome even when the surrounding rule has the
     * default `failOnEmptyShould` configuration.
     *
     * Java has a single `containNumberOfElements` factory; PHP splits it by
     * subject type because the count condition is item-type-agnostic and
     * PHPStan can't bind a free `@template T` from a `DescribedPredicate<int>`
     * input alone. Each typed factory hardcodes T at the return-type level —
     * matches the same pattern as `accessFieldsWhere() : ArchCondition<PhpClassLike>`.
     *
     * @param DescribedPredicate<int> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function containNumberOfClasses(DescribedPredicate $predicate): ArchCondition
    {
        /** @var ContainNumberOfElementsCondition<PhpClassLike> $cond */
        $cond = new ContainNumberOfElementsCondition($predicate);
        return $cond;
    }

    /**
     * @param DescribedPredicate<int> $predicate
     * @return ArchCondition<PhpMember>
     */
    public static function containNumberOfMembers(DescribedPredicate $predicate): ArchCondition
    {
        /** @var ContainNumberOfElementsCondition<PhpMember> $cond */
        $cond = new ContainNumberOfElementsCondition($predicate);
        return $cond;
    }

    /**
     * @param DescribedPredicate<int> $predicate
     * @return ArchCondition<PhpMethod>
     */
    public static function containNumberOfMethods(DescribedPredicate $predicate): ArchCondition
    {
        /** @var ContainNumberOfElementsCondition<PhpMethod> $cond */
        $cond = new ContainNumberOfElementsCondition($predicate);
        return $cond;
    }

    /**
     * @param DescribedPredicate<int> $predicate
     * @return ArchCondition<PhpProperty>
     */
    public static function containNumberOfFields(DescribedPredicate $predicate): ArchCondition
    {
        /** @var ContainNumberOfElementsCondition<PhpProperty> $cond */
        $cond = new ContainNumberOfElementsCondition($predicate);
        return $cond;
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

    // ============================================================ class-level access-target conditions

    private const FIELD_READ_KINDS = [
        PhpAccessKind::PROPERTY_READ,
        PhpAccessKind::STATIC_PROPERTY_READ,
        PhpAccessKind::CONSTANT_ACCESS,
    ];

    private const FIELD_WRITE_KINDS = [
        PhpAccessKind::PROPERTY_WRITE,
        PhpAccessKind::STATIC_PROPERTY_WRITE,
    ];

    private const FIELD_KINDS = [
        PhpAccessKind::PROPERTY_READ,
        PhpAccessKind::PROPERTY_WRITE,
        PhpAccessKind::STATIC_PROPERTY_READ,
        PhpAccessKind::STATIC_PROPERTY_WRITE,
        PhpAccessKind::CONSTANT_ACCESS,
    ];

    private const METHOD_CALL_KINDS = [
        PhpAccessKind::METHOD_CALL,
        PhpAccessKind::METHOD_REFERENCE,
    ];

    private const CONSTRUCTOR_CALL_KINDS = [
        PhpAccessKind::INSTANTIATION,
    ];

    private const CODE_UNIT_CALL_KINDS = [
        PhpAccessKind::METHOD_CALL,
        PhpAccessKind::METHOD_REFERENCE,
        PhpAccessKind::INSTANTIATION,
    ];

    private const ALL_DYNAMIC_ACCESS_KINDS = [
        PhpAccessKind::METHOD_CALL,
        PhpAccessKind::METHOD_REFERENCE,
        PhpAccessKind::INSTANTIATION,
        PhpAccessKind::PROPERTY_READ,
        PhpAccessKind::PROPERTY_WRITE,
        PhpAccessKind::STATIC_PROPERTY_READ,
        PhpAccessKind::STATIC_PROPERTY_WRITE,
        PhpAccessKind::CONSTANT_ACCESS,
        PhpAccessKind::INSTANCEOF,
    ];

    /**
     * "access fields where <predicate>" — at least one field-shaped access on
     * this class must satisfy the predicate.
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function accessFieldsWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::FIELD_KINDS, only: false, verbDescription: 'access fields where');
    }

    /**
     * "get fields where <predicate>" — at least one read-shaped field access
     * matches.
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function getFieldsWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::FIELD_READ_KINDS, only: false, verbDescription: 'get fields where');
    }

    /**
     * "set fields where <predicate>" — at least one write-shaped field access
     * matches.
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function setFieldsWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::FIELD_WRITE_KINDS, only: false, verbDescription: 'set fields where');
    }

    /**
     * "only access fields that <predicate-on-target-property>" — every
     * field-shaped access must resolve to a property the predicate accepts.
     * Accesses whose target is unresolved or external (target owner not in
     * the imported set) are skipped — same Java semantics.
     *
     * @param DescribedPredicate<PhpProperty> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyAccessFieldsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpProperty::class, onUnresolved: true)
            ->as('only access fields that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::FIELD_KINDS, only: true, verbDescription: '');
    }

    /**
     * "call methods that <predicate-on-target-method>" — at least one
     * method-call-shaped access matches. Unresolved targets (vendor classes,
     * dynamic dispatch) don't count as matches: any-mode requires positive
     * evidence the predicate is satisfied.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function callMethodsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: false)
            ->as('call methods that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::METHOD_CALL_KINDS, only: false, verbDescription: '');
    }

    /**
     * "call methods where <predicate-on-access>" — escape hatch over the raw
     * `PhpAccess`. Useful when matching by source line or origin.
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function callMethodWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::METHOD_CALL_KINDS, only: false, verbDescription: 'call method where');
    }

    /**
     * "only call methods that <predicate-on-target-method>" — every method
     * call must resolve to a method the predicate accepts (skipping external
     * and unresolved targets).
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyCallMethodsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: true)
            ->as('only call methods that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::METHOD_CALL_KINDS, only: true, verbDescription: '');
    }

    /**
     * "call constructors that <predicate-on-target-method>" — at least one
     * `new`-shaped access targets a `__construct` matching the predicate.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function callConstructorsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: false)
            ->as('call constructors that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::CONSTRUCTOR_CALL_KINDS, only: false, verbDescription: '');
    }

    /**
     * "call constructors where <predicate-on-access>".
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function callConstructorWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::CONSTRUCTOR_CALL_KINDS, only: false, verbDescription: 'call constructor where');
    }

    /**
     * "only call constructors that <predicate-on-target-method>".
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyCallConstructorsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: true)
            ->as('only call constructors that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::CONSTRUCTOR_CALL_KINDS, only: true, verbDescription: '');
    }

    /**
     * "call code units that <predicate-on-target-method>" — combines
     * `callMethodsThat` and `callConstructorsThat` into one filter.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function callCodeUnitsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: false)
            ->as('call code units that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::CODE_UNIT_CALL_KINDS, only: false, verbDescription: '');
    }

    /**
     * "only call code units that <predicate-on-target-method>".
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyCallCodeUnitsThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMethod::class, onUnresolved: true)
            ->as('only call code units that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::CODE_UNIT_CALL_KINDS, only: true, verbDescription: '');
    }

    /**
     * "only access members that <predicate-on-target-member>".
     *
     * @param DescribedPredicate<PhpMember> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyAccessMembersThat(DescribedPredicate $predicate): ArchCondition
    {
        $accessPredicate = self::resolvedMemberMatches($predicate, PhpMember::class, onUnresolved: true)
            ->as('only access members that %s', $predicate->getDescription());
        return new ClassAccessTargetCondition($accessPredicate, self::ALL_DYNAMIC_ACCESS_KINDS, only: true, verbDescription: '');
    }

    /**
     * "access target where <predicate-on-access>" — low-level escape hatch
     * over `PhpAccess`. Combine with `PhpAccessPredicates` factories.
     *
     * @param DescribedPredicate<PhpAccess> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function accessTargetWhere(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessTargetCondition($predicate, self::ALL_DYNAMIC_ACCESS_KINDS, only: false, verbDescription: 'access target where');
    }

    /**
     * "access classes that reside in namespace `<identifier>`" — convenience
     * over `accessClassesThat(PhpClassLikePredicates::resideInNamespace(...))`.
     *
     * @return ArchCondition<PhpClassLike>
     */
    public static function accessClassesThatResideIn(string $namespaceIdentifier): ArchCondition
    {
        return self::accessClassesThat(
            PhpClassLikePredicates::resideInNamespace($namespaceIdentifier),
        );
    }

    /**
     * @return ArchCondition<PhpClassLike>
     */
    public static function accessClassesThatResideInAnyNamespace(string ...$namespaceIdentifiers): ArchCondition
    {
        return self::accessClassesThat(
            PhpClassLikePredicates::resideInAnyNamespace(...$namespaceIdentifiers),
        );
    }

    /**
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyBeAccessedByAnyNamespace(string ...$namespaceIdentifiers): ArchCondition
    {
        return self::onlyBeAccessedByClassesThat(
            PhpClassLikePredicates::resideInAnyNamespace(...$namespaceIdentifiers),
        );
    }

    /**
     * "be accessed by methods that <predicate>" — class scope. At least one
     * incoming access must have an originating method matching the predicate.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function beAccessedByMethodsThatClass(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessedByMethodsCondition($predicate, only: false);
    }

    /**
     * "only be accessed by methods that <predicate>" — class scope.
     *
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return ArchCondition<PhpClassLike>
     */
    public static function onlyBeAccessedByMethodsThatClass(DescribedPredicate $predicate): ArchCondition
    {
        return new ClassAccessedByMethodsCondition($predicate, only: true);
    }

    /**
     * Lift a member-typed predicate into an access predicate that resolves the
     * access to its target member, then asks the predicate.
     *
     * `$onUnresolved` controls behavior when the access can't be statically
     * resolved (vendor target outside the imported set, magic method, dynamic
     * dispatch). For "only X" rules pass `true` — unresolved accesses don't
     * violate (Java's `optionalContains(...).or(optionalEmpty())` semantics).
     * For "X" (any-mode) rules pass `false` — unresolved accesses don't count
     * as positive matches.
     *
     * @template TM of PhpMember
     * @param DescribedPredicate<TM> $predicate
     * @param class-string<TM> $expectedClass
     * @return DescribedPredicate<PhpAccess>
     */
    private static function resolvedMemberMatches(DescribedPredicate $predicate, string $expectedClass, bool $onUnresolved): DescribedPredicate
    {
        return DescribedPredicate::describe(
            $predicate->getDescription(),
            static function (PhpAccess $access) use ($predicate, $expectedClass, $onUnresolved): bool {
                $member = $access->getTarget()->resolveMember();
                if ($member === null) {
                    return $onUnresolved;
                }
                if (!$member instanceof $expectedClass) {
                    return $onUnresolved;
                }
                return $predicate->test($member);
            },
        );
    }
}
