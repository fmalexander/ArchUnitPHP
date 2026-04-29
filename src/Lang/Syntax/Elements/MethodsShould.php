<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;

/**
 * Should-side of `methods().should()`. Mirrors `lang/syntax/elements/MethodsShould.java`
 * + `CodeUnitsShould.java`.
 */
interface MethodsShould
{
    /**
     * @param ArchCondition<PhpMethod> $condition
     */
    public function byCondition(ArchCondition $condition): MethodsShouldConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): MethodsShouldConjunction;

    public function notHaveName(string $name): MethodsShouldConjunction;

    public function haveNameMatching(string $regex): MethodsShouldConjunction;

    public function haveNameNotMatching(string $regex): MethodsShouldConjunction;

    public function haveNameStartingWith(string $prefix): MethodsShouldConjunction;

    public function haveNameNotStartingWith(string $prefix): MethodsShouldConjunction;

    public function haveNameEndingWith(string $suffix): MethodsShouldConjunction;

    public function haveNameNotEndingWith(string $suffix): MethodsShouldConjunction;

    public function haveNameContaining(string $infix): MethodsShouldConjunction;

    public function haveNameNotContaining(string $infix): MethodsShouldConjunction;

    public function haveFullName(string $fullName): MethodsShouldConjunction;

    public function notHaveFullName(string $fullName): MethodsShouldConjunction;

    public function haveFullNameMatching(string $regex): MethodsShouldConjunction;

    public function haveFullNameNotMatching(string $regex): MethodsShouldConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function bePublic(): MethodsShouldConjunction;

    public function notBePublic(): MethodsShouldConjunction;

    public function beProtected(): MethodsShouldConjunction;

    public function notBeProtected(): MethodsShouldConjunction;

    public function bePrivate(): MethodsShouldConjunction;

    public function notBePrivate(): MethodsShouldConjunction;

    public function haveModifier(PhpModifier $modifier): MethodsShouldConjunction;

    public function notHaveModifier(PhpModifier $modifier): MethodsShouldConjunction;

    public function beStatic(): MethodsShouldConjunction;

    public function notBeStatic(): MethodsShouldConjunction;

    public function beFinal(): MethodsShouldConjunction;

    public function notBeFinal(): MethodsShouldConjunction;

    public function beAbstract(): MethodsShouldConjunction;

    public function notBeAbstract(): MethodsShouldConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function beDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notBeDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beDeclaredInClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction;

    // ------------------------------------------------------------ method-specific signatures

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function haveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notHaveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction;

    /**
     * @param array<int,class-string|string> $parameterTypes
     */
    public function haveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction;

    /**
     * @param array<int,class-string|string> $parameterTypes
     */
    public function notHaveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function declareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notDeclareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction;

    // ------------------------------------------------------------ access conditions

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function beAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction;

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction;

    // ------------------------------------------------------------ count

    /**
     * Assert a property of the *count* of methods reaching this should-clause.
     * Self-flags `acceptsEmptyInput()` so a count of zero is a valid outcome.
     *
     * @param DescribedPredicate<int> $predicate
     */
    public function containNumberOfElements(DescribedPredicate $predicate): MethodsShouldConjunction;
}
