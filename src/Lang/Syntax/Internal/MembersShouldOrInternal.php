<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShould;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShouldConjunction;

/**
 * `orShould()`-mode delegate for `MembersShouldInternal`. Each captured clause
 * goes through `orAppend()` instead of `append()`.
 *
 * @internal
 */
final class MembersShouldOrInternal implements MembersShould
{
    public function __construct(
        private readonly MembersShouldInternal $parent,
    ) {
    }

    #[\Override] public function byCondition(ArchCondition $condition): MembersShouldConjunction { return $this->parent->orAppend($condition); }

    #[\Override] public function haveName(string $name): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::name($name))); }
    #[\Override] public function notHaveName(string $name): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::name($name)->negate())); }
    #[\Override] public function haveNameMatching(string $regex): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameMatching($regex))); }
    #[\Override] public function haveNameNotMatching(string $regex): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameMatching($regex)->negate())); }
    #[\Override] public function haveNameStartingWith(string $prefix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameStartingWith($prefix))); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate())); }
    #[\Override] public function haveNameEndingWith(string $suffix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameEndingWith($suffix))); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate())); }
    #[\Override] public function haveNameContaining(string $infix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameContaining($infix))); }
    #[\Override] public function haveNameNotContaining(string $infix): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::nameContaining($infix)->negate())); }
    #[\Override] public function haveFullName(string $fullName): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::fullName($fullName))); }
    #[\Override] public function notHaveFullName(string $fullName): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::fullName($fullName)->negate())); }
    #[\Override] public function haveFullNameMatching(string $regex): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::fullNameMatching($regex))); }
    #[\Override] public function haveFullNameNotMatching(string $regex): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate())); }

    #[\Override] public function bePublic(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isPublic())); }
    #[\Override] public function notBePublic(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isPublic()->negate())); }
    #[\Override] public function beProtected(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isProtected())); }
    #[\Override] public function notBeProtected(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isProtected()->negate())); }
    #[\Override] public function bePrivate(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isPrivate())); }
    #[\Override] public function notBePrivate(): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::isPrivate()->negate())); }
    #[\Override] public function haveModifier(PhpModifier $modifier): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::modifier($modifier))); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::modifier($modifier)->negate())); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::annotatedWith($attribute))); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate())); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute))); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate())); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::declaredIn($type))); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::declaredIn($type)->negate())); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpMemberPredicates::declaredInClassesThat($predicate))); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): MembersShouldConjunction { return $this->parent->orAppend(ArchConditions::containNumberOfMembers($predicate)); }
}
