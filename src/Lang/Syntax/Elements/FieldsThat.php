<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;

/**
 * Predicate side of `fields().that()` / `properties().that()`. Mirrors
 * `lang/syntax/elements/FieldsThat.java`.
 */
interface FieldsThat
{
    /**
     * @param DescribedPredicate<PhpProperty> $predicate
     */
    public function byFilter(DescribedPredicate $predicate): GivenFieldsConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): GivenFieldsConjunction;

    public function doNotHaveName(string $name): GivenFieldsConjunction;

    public function haveNameMatching(string $regex): GivenFieldsConjunction;

    public function haveNameNotMatching(string $regex): GivenFieldsConjunction;

    public function haveNameStartingWith(string $prefix): GivenFieldsConjunction;

    public function haveNameNotStartingWith(string $prefix): GivenFieldsConjunction;

    public function haveNameEndingWith(string $suffix): GivenFieldsConjunction;

    public function haveNameNotEndingWith(string $suffix): GivenFieldsConjunction;

    public function haveNameContaining(string $infix): GivenFieldsConjunction;

    public function haveNameNotContaining(string $infix): GivenFieldsConjunction;

    public function haveFullName(string $fullName): GivenFieldsConjunction;

    public function doNotHaveFullName(string $fullName): GivenFieldsConjunction;

    public function haveFullNameMatching(string $regex): GivenFieldsConjunction;

    public function haveFullNameNotMatching(string $regex): GivenFieldsConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function arePublic(): GivenFieldsConjunction;

    public function areNotPublic(): GivenFieldsConjunction;

    public function areProtected(): GivenFieldsConjunction;

    public function areNotProtected(): GivenFieldsConjunction;

    public function arePrivate(): GivenFieldsConjunction;

    public function areNotPrivate(): GivenFieldsConjunction;

    public function haveModifier(PhpModifier $modifier): GivenFieldsConjunction;

    public function doNotHaveModifier(PhpModifier $modifier): GivenFieldsConjunction;

    public function areStatic(): GivenFieldsConjunction;

    public function areNotStatic(): GivenFieldsConjunction;

    public function areFinal(): GivenFieldsConjunction;

    public function areNotFinal(): GivenFieldsConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areDeclaredIn(string|DescribedPredicate $type): GivenFieldsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areNotDeclaredIn(string|DescribedPredicate $type): GivenFieldsConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenFieldsConjunction;

    // ------------------------------------------------------------ field-specific

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function haveRawType(string|DescribedPredicate $type): GivenFieldsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function doNotHaveRawType(string|DescribedPredicate $type): GivenFieldsConjunction;

    public function areReadonly(): GivenFieldsConjunction;

    public function areNotReadonly(): GivenFieldsConjunction;

    public function arePromoted(): GivenFieldsConjunction;

    public function areNotPromoted(): GivenFieldsConjunction;

    public function areHooked(): GivenFieldsConjunction;

    public function areNotHooked(): GivenFieldsConjunction;
}
