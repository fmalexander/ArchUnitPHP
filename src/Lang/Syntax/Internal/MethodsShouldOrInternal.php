<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpMethodPredicates;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShould;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShouldConjunction;

/**
 * `orShould()`-mode delegate for `MethodsShouldInternal`.
 *
 * @internal
 */
final class MethodsShouldOrInternal implements MethodsShould
{
    public function __construct(
        private readonly MethodsShouldInternal $parent,
    ) {
    }

    #[\Override] public function byCondition(ArchCondition $condition): MethodsShouldConjunction { return $this->parent->orAppend($condition); }

    #[\Override] public function haveName(string $name): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::name($name)); }
    #[\Override] public function notHaveName(string $name): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function notHaveFullName(string $fullName): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function bePublic(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPublic()); }
    #[\Override] public function notBePublic(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function beProtected(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isProtected()); }
    #[\Override] public function notBeProtected(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function bePrivate(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function notBePrivate(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function beStatic(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isStatic()); }
    #[\Override] public function notBeStatic(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function beFinal(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isFinal()); }
    #[\Override] public function notBeFinal(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isFinal()->negate()); }
    #[\Override] public function beAbstract(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isAbstract()); }
    #[\Override] public function notBeAbstract(): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isAbstract()->negate()); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    #[\Override] public function haveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::rawReturnType($type)); }
    #[\Override] public function notHaveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::rawReturnType($type)->negate()); }
    #[\Override] public function haveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::rawParameterTypes($parameterTypes)); }
    #[\Override] public function notHaveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::rawParameterTypes($parameterTypes)->negate()); }
    #[\Override] public function declareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::declaresThrowableOfType($type)); }
    #[\Override] public function notDeclareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->parent->orAppendPredicate(PhpMethodPredicates::declaresThrowableOfType($type)->negate()); }

    // ------------------------------------------------------------ access conditions (or-mode wraps a class condition)

    #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asMethodCondition(ArchConditions::beAccessedByClassesThatMember($predicate))); }
    #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asMethodCondition(ArchConditions::onlyBeAccessedByClassesThatMember($predicate))); }
    #[\Override] public function beAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asMethodCondition(ArchConditions::beAccessedByMethodsThat($predicate))); }
    #[\Override] public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asMethodCondition(ArchConditions::never(ArchConditions::beAccessedByMethodsThat($predicate)))); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->parent->orAppend(ArchConditions::containNumberOfMethods($predicate)); }
}
