<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;

/**
 * Should-side of `members().should()`. Mirrors `lang/syntax/elements/MembersShould.java`.
 *
 * Java-only: `bePackagePrivate`, `notBePackagePrivate` (no PHP analogue) — dropped.
 */
interface MembersShould
{
    /**
     * @param ArchCondition<PhpMember> $condition
     */
    public function byCondition(ArchCondition $condition): MembersShouldConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): MembersShouldConjunction;

    public function notHaveName(string $name): MembersShouldConjunction;

    public function haveNameMatching(string $regex): MembersShouldConjunction;

    public function haveNameNotMatching(string $regex): MembersShouldConjunction;

    public function haveNameStartingWith(string $prefix): MembersShouldConjunction;

    public function haveNameNotStartingWith(string $prefix): MembersShouldConjunction;

    public function haveNameEndingWith(string $suffix): MembersShouldConjunction;

    public function haveNameNotEndingWith(string $suffix): MembersShouldConjunction;

    public function haveNameContaining(string $infix): MembersShouldConjunction;

    public function haveNameNotContaining(string $infix): MembersShouldConjunction;

    public function haveFullName(string $fullName): MembersShouldConjunction;

    public function notHaveFullName(string $fullName): MembersShouldConjunction;

    public function haveFullNameMatching(string $regex): MembersShouldConjunction;

    public function haveFullNameNotMatching(string $regex): MembersShouldConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function bePublic(): MembersShouldConjunction;

    public function notBePublic(): MembersShouldConjunction;

    public function beProtected(): MembersShouldConjunction;

    public function notBeProtected(): MembersShouldConjunction;

    public function bePrivate(): MembersShouldConjunction;

    public function notBePrivate(): MembersShouldConjunction;

    public function haveModifier(PhpModifier $modifier): MembersShouldConjunction;

    public function notHaveModifier(PhpModifier $modifier): MembersShouldConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function beDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notBeDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beDeclaredInClassesThat(DescribedPredicate $predicate): MembersShouldConjunction;

    // ------------------------------------------------------------ count

    /**
     * Assert a property of the *count* of members reaching this should-clause.
     * Mirrors `MembersShould::containNumberOfElements`. Self-flags
     * `acceptsEmptyInput()` so a count of zero is a valid outcome.
     *
     * @param DescribedPredicate<int> $predicate
     */
    public function containNumberOfElements(DescribedPredicate $predicate): MembersShouldConjunction;
}
