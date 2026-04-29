<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;

/**
 * Predicate side of `members().that()`. Mirrors `lang/syntax/elements/MembersThat.java`.
 *
 * Java declares this generic over `<CONJUNCTION>` so each subject (Members /
 * Methods / Fields / CodeUnits / Constructors) can specialize the chain.
 * PHP has no method-level generics, so every concrete `*That` interface
 * extends this with covariant return types narrowed to its own conjunction.
 *
 * Java-only constructs intentionally dropped: `arePackagePrivate`,
 * `areNotPackagePrivate` (no PHP analogue).
 */
interface MembersThat
{
    /**
     * @param DescribedPredicate<PhpMember> $predicate
     */
    public function byFilter(DescribedPredicate $predicate): GivenMembersConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): GivenMembersConjunction;

    public function doNotHaveName(string $name): GivenMembersConjunction;

    public function haveNameMatching(string $regex): GivenMembersConjunction;

    public function haveNameNotMatching(string $regex): GivenMembersConjunction;

    public function haveNameStartingWith(string $prefix): GivenMembersConjunction;

    public function haveNameNotStartingWith(string $prefix): GivenMembersConjunction;

    public function haveNameEndingWith(string $suffix): GivenMembersConjunction;

    public function haveNameNotEndingWith(string $suffix): GivenMembersConjunction;

    public function haveNameContaining(string $infix): GivenMembersConjunction;

    public function haveNameNotContaining(string $infix): GivenMembersConjunction;

    public function haveFullName(string $fullName): GivenMembersConjunction;

    public function doNotHaveFullName(string $fullName): GivenMembersConjunction;

    public function haveFullNameMatching(string $regex): GivenMembersConjunction;

    public function haveFullNameNotMatching(string $regex): GivenMembersConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function arePublic(): GivenMembersConjunction;

    public function areNotPublic(): GivenMembersConjunction;

    public function areProtected(): GivenMembersConjunction;

    public function areNotProtected(): GivenMembersConjunction;

    public function arePrivate(): GivenMembersConjunction;

    public function areNotPrivate(): GivenMembersConjunction;

    public function haveModifier(PhpModifier $modifier): GivenMembersConjunction;

    public function doNotHaveModifier(PhpModifier $modifier): GivenMembersConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areDeclaredIn(string|DescribedPredicate $type): GivenMembersConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areNotDeclaredIn(string|DescribedPredicate $type): GivenMembersConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenMembersConjunction;
}
