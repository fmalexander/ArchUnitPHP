<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ArchCondition;

/**
 * Should-side of `fields().should()`. Mirrors `lang/syntax/elements/FieldsShould.java`.
 */
interface FieldsShould
{
    /**
     * @param ArchCondition<PhpProperty> $condition
     */
    public function byCondition(ArchCondition $condition): FieldsShouldConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): FieldsShouldConjunction;

    public function notHaveName(string $name): FieldsShouldConjunction;

    public function haveNameMatching(string $regex): FieldsShouldConjunction;

    public function haveNameNotMatching(string $regex): FieldsShouldConjunction;

    public function haveNameStartingWith(string $prefix): FieldsShouldConjunction;

    public function haveNameNotStartingWith(string $prefix): FieldsShouldConjunction;

    public function haveNameEndingWith(string $suffix): FieldsShouldConjunction;

    public function haveNameNotEndingWith(string $suffix): FieldsShouldConjunction;

    public function haveNameContaining(string $infix): FieldsShouldConjunction;

    public function haveNameNotContaining(string $infix): FieldsShouldConjunction;

    public function haveFullName(string $fullName): FieldsShouldConjunction;

    public function notHaveFullName(string $fullName): FieldsShouldConjunction;

    public function haveFullNameMatching(string $regex): FieldsShouldConjunction;

    public function haveFullNameNotMatching(string $regex): FieldsShouldConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function bePublic(): FieldsShouldConjunction;

    public function notBePublic(): FieldsShouldConjunction;

    public function beProtected(): FieldsShouldConjunction;

    public function notBeProtected(): FieldsShouldConjunction;

    public function bePrivate(): FieldsShouldConjunction;

    public function notBePrivate(): FieldsShouldConjunction;

    public function haveModifier(PhpModifier $modifier): FieldsShouldConjunction;

    public function notHaveModifier(PhpModifier $modifier): FieldsShouldConjunction;

    public function beStatic(): FieldsShouldConjunction;

    public function notBeStatic(): FieldsShouldConjunction;

    public function beFinal(): FieldsShouldConjunction;

    public function notBeFinal(): FieldsShouldConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function beDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notBeDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beDeclaredInClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction;

    // ------------------------------------------------------------ field-specific

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function haveRawType(string|DescribedPredicate $type): FieldsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notHaveRawType(string|DescribedPredicate $type): FieldsShouldConjunction;

    public function beReadonly(): FieldsShouldConjunction;

    public function notBeReadonly(): FieldsShouldConjunction;

    public function bePromoted(): FieldsShouldConjunction;

    public function notBePromoted(): FieldsShouldConjunction;

    public function beHooked(): FieldsShouldConjunction;

    public function notBeHooked(): FieldsShouldConjunction;

    // ------------------------------------------------------------ access conditions

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function beAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction;

    // ------------------------------------------------------------ count

    /**
     * Assert a property of the *count* of fields reaching this should-clause.
     * Self-flags `acceptsEmptyInput()` so a count of zero is a valid outcome.
     *
     * @param DescribedPredicate<int> $predicate
     */
    public function containNumberOfElements(DescribedPredicate $predicate): FieldsShouldConjunction;
}
