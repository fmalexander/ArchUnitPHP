<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpParameter;

/**
 * Predicate side of `methods().that()`. Mirrors `lang/syntax/elements/MethodsThat.java`
 * + `CodeUnitsThat.java`. Includes everything `MembersThat` declares (with
 * narrowed `GivenMethodsConjunction` return) plus method-specific predicates:
 * raw return type, raw parameter types, declared throws, isStatic, isFinal,
 * isAbstract, isConstructor, isMagic.
 *
 * `codeUnits()` and `constructors()` entry-points re-use `GivenMethods` —
 * PHP has no real distinction between methods and constructors at the type
 * level (a constructor is just a method named `__construct`), so a unified
 * surface keeps the type lattice manageable while still supporting Java-style
 * `constructors()` filters via the entry-point transformer.
 */
interface MethodsThat
{
    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function byFilter(DescribedPredicate $predicate): GivenMethodsConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): GivenMethodsConjunction;

    public function doNotHaveName(string $name): GivenMethodsConjunction;

    public function haveNameMatching(string $regex): GivenMethodsConjunction;

    public function haveNameNotMatching(string $regex): GivenMethodsConjunction;

    public function haveNameStartingWith(string $prefix): GivenMethodsConjunction;

    public function haveNameNotStartingWith(string $prefix): GivenMethodsConjunction;

    public function haveNameEndingWith(string $suffix): GivenMethodsConjunction;

    public function haveNameNotEndingWith(string $suffix): GivenMethodsConjunction;

    public function haveNameContaining(string $infix): GivenMethodsConjunction;

    public function haveNameNotContaining(string $infix): GivenMethodsConjunction;

    public function haveFullName(string $fullName): GivenMethodsConjunction;

    public function doNotHaveFullName(string $fullName): GivenMethodsConjunction;

    public function haveFullNameMatching(string $regex): GivenMethodsConjunction;

    public function haveFullNameNotMatching(string $regex): GivenMethodsConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function arePublic(): GivenMethodsConjunction;

    public function areNotPublic(): GivenMethodsConjunction;

    public function areProtected(): GivenMethodsConjunction;

    public function areNotProtected(): GivenMethodsConjunction;

    public function arePrivate(): GivenMethodsConjunction;

    public function areNotPrivate(): GivenMethodsConjunction;

    public function haveModifier(PhpModifier $modifier): GivenMethodsConjunction;

    public function doNotHaveModifier(PhpModifier $modifier): GivenMethodsConjunction;

    public function areStatic(): GivenMethodsConjunction;

    public function areNotStatic(): GivenMethodsConjunction;

    public function areFinal(): GivenMethodsConjunction;

    public function areNotFinal(): GivenMethodsConjunction;

    public function areAbstract(): GivenMethodsConjunction;

    public function areNotAbstract(): GivenMethodsConjunction;

    // ------------------------------------------------------------ kind

    public function areConstructors(): GivenMethodsConjunction;

    public function areNotConstructors(): GivenMethodsConjunction;

    public function areMagicMethods(): GivenMethodsConjunction;

    public function areNotMagicMethods(): GivenMethodsConjunction;

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction;

    // ------------------------------------------------------------ declared-in

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areDeclaredIn(string|DescribedPredicate $type): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areNotDeclaredIn(string|DescribedPredicate $type): GivenMethodsConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenMethodsConjunction;

    // ------------------------------------------------------------ method-specific signatures

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function haveRawReturnType(string|DescribedPredicate $type): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function doNotHaveRawReturnType(string|DescribedPredicate $type): GivenMethodsConjunction;

    /**
     * @param array<int,class-string|string> $parameterTypes
     */
    public function haveRawParameterTypes(array $parameterTypes): GivenMethodsConjunction;

    /**
     * @param array<int,class-string|string> $parameterTypes
     */
    public function doNotHaveRawParameterTypes(array $parameterTypes): GivenMethodsConjunction;

    /**
     * @param DescribedPredicate<PhpParameter> $predicate
     */
    public function haveAnyParameterThat(DescribedPredicate $predicate): GivenMethodsConjunction;

    /**
     * @param DescribedPredicate<PhpParameter> $predicate
     */
    public function haveAllParameters(DescribedPredicate $predicate): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function declareThrowableOfType(string|DescribedPredicate $type): GivenMethodsConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function doNotDeclareThrowableOfType(string|DescribedPredicate $type): GivenMethodsConjunction;
}
