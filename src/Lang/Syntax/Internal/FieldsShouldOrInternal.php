<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpPropertyPredicates;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShould;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShouldConjunction;

/**
 * `orShould()`-mode delegate for `FieldsShouldInternal`.
 *
 * @internal
 */
final class FieldsShouldOrInternal implements FieldsShould
{
    public function __construct(
        private readonly FieldsShouldInternal $parent,
    ) {
    }

    #[\Override] public function byCondition(ArchCondition $condition): FieldsShouldConjunction { return $this->parent->orAppend($condition); }

    #[\Override] public function haveName(string $name): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::name($name)); }
    #[\Override] public function notHaveName(string $name): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function notHaveFullName(string $fullName): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function bePublic(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPublic()); }
    #[\Override] public function notBePublic(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function beProtected(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isProtected()); }
    #[\Override] public function notBeProtected(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function bePrivate(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function notBePrivate(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function beStatic(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isStatic()); }
    #[\Override] public function notBeStatic(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function beFinal(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isFinal()); }
    #[\Override] public function notBeFinal(): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::isFinal()->negate()); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppendMemberPredicate(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    #[\Override] public function haveRawType(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::rawType($type)); }
    #[\Override] public function notHaveRawType(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::rawType($type)->negate()); }
    #[\Override] public function beReadonly(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isReadonly()); }
    #[\Override] public function notBeReadonly(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isReadonly()->negate()); }
    #[\Override] public function bePromoted(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isPromoted()); }
    #[\Override] public function notBePromoted(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isPromoted()->negate()); }
    #[\Override] public function beHooked(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isHooked()); }
    #[\Override] public function notBeHooked(): FieldsShouldConjunction { return $this->parent->orAppendPredicate(PhpPropertyPredicates::isHooked()->negate()); }

    #[\Override] public function beAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asPropertyCondition(ArchConditions::beAccessedByMethodsThat($predicate))); }
    #[\Override] public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asPropertyCondition(ArchConditions::never(ArchConditions::beAccessedByMethodsThat($predicate)))); }
    #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asPropertyCondition(ArchConditions::beAccessedByClassesThatMember($predicate))); }
    #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppend(MemberConditionAdapters::asPropertyCondition(ArchConditions::onlyBeAccessedByClassesThatMember($predicate))); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->parent->orAppend(ArchConditions::containNumberOfFields($predicate)); }
}
