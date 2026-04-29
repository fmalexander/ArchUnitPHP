<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpModifier;

/**
 * Predicate side of `classes().that()`. Each method captures a predicate that
 * filters the input set and returns a `GivenClassesConjunction` for further
 * chaining. Mirrors `lang/syntax/elements/ClassesThat.java` minus Java-only
 * constructs (records, inner/local/member/nested classes, package-private).
 *
 * The DSL prefers fluent name-prefixed methods (`haveSimpleName`, etc.) over
 * raw predicates — the `byFilter(...)` escape hatch accepts a custom
 * `DescribedPredicate<PhpClassLike>` for cases the named methods don't cover.
 */
interface ClassesThat
{
    // ------------------------------------------------------------ raw predicate escape hatch

    /**
     * Apply an arbitrary `DescribedPredicate<PhpClassLike>` to filter the input
     * set. Use the named methods on this interface where possible; this is the
     * escape hatch for custom predicates.
     *
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function byFilter(DescribedPredicate $predicate): GivenClassesConjunction;

    // ------------------------------------------------------------ names

    public function haveName(string $name): GivenClassesConjunction;

    public function doNotHaveName(string $name): GivenClassesConjunction;

    public function haveNameMatching(string $regex): GivenClassesConjunction;

    public function haveNameNotMatching(string $regex): GivenClassesConjunction;

    public function haveNameStartingWith(string $prefix): GivenClassesConjunction;

    public function haveNameNotStartingWith(string $prefix): GivenClassesConjunction;

    public function haveNameEndingWith(string $suffix): GivenClassesConjunction;

    public function haveNameNotEndingWith(string $suffix): GivenClassesConjunction;

    public function haveNameContaining(string $infix): GivenClassesConjunction;

    public function haveNameNotContaining(string $infix): GivenClassesConjunction;

    public function haveSimpleName(string $name): GivenClassesConjunction;

    public function doNotHaveSimpleName(string $name): GivenClassesConjunction;

    public function haveSimpleNameStartingWith(string $prefix): GivenClassesConjunction;

    public function haveSimpleNameNotStartingWith(string $prefix): GivenClassesConjunction;

    public function haveSimpleNameEndingWith(string $suffix): GivenClassesConjunction;

    public function haveSimpleNameNotEndingWith(string $suffix): GivenClassesConjunction;

    public function haveSimpleNameContaining(string $infix): GivenClassesConjunction;

    public function haveSimpleNameNotContaining(string $infix): GivenClassesConjunction;

    public function haveFullyQualifiedName(string $name): GivenClassesConjunction;

    public function doNotHaveFullyQualifiedName(string $name): GivenClassesConjunction;

    public function haveFullName(string $name): GivenClassesConjunction;

    public function haveFullNameMatching(string $regex): GivenClassesConjunction;

    public function haveFullNameNotMatching(string $regex): GivenClassesConjunction;

    // ------------------------------------------------------------ namespaces / packages

    public function resideInANamespace(string $namespaceIdentifier): GivenClassesConjunction;

    public function resideInAnyNamespace(string ...$namespaceIdentifiers): GivenClassesConjunction;

    public function resideOutsideOfNamespace(string $namespaceIdentifier): GivenClassesConjunction;

    public function resideOutsideOfNamespaces(string ...$namespaceIdentifiers): GivenClassesConjunction;

    /** Java-vocabulary alias for `resideInANamespace()`. */
    public function resideInAPackage(string $namespaceIdentifier): GivenClassesConjunction;

    /** Java-vocabulary alias for `resideInAnyNamespace()`. */
    public function resideInAnyPackage(string ...$namespaceIdentifiers): GivenClassesConjunction;

    /** Java-vocabulary alias for `resideOutsideOfNamespace()`. */
    public function resideOutsideOfPackage(string $namespaceIdentifier): GivenClassesConjunction;

    /** Java-vocabulary alias for `resideOutsideOfNamespaces()`. */
    public function resideOutsideOfPackages(string ...$namespaceIdentifiers): GivenClassesConjunction;

    // ------------------------------------------------------------ assignability / inheritance

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areAssignableTo(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areNotAssignableTo(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areAssignableFrom(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function areNotAssignableFrom(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function implement(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function doNotImplement(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function extend(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function doNotExtend(string|DescribedPredicate $type): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $trait
     */
    public function useTrait(string|DescribedPredicate $trait): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $trait
     */
    public function doNotUseTrait(string|DescribedPredicate $trait): GivenClassesConjunction;

    /**
     * @param class-string ...$classes
     */
    public function belongToAnyOf(string ...$classes): GivenClassesConjunction;

    // ------------------------------------------------------------ modifiers / visibility

    public function arePublic(): GivenClassesConjunction;

    public function areNotPublic(): GivenClassesConjunction;

    public function areProtected(): GivenClassesConjunction;

    public function areNotProtected(): GivenClassesConjunction;

    public function arePrivate(): GivenClassesConjunction;

    public function areNotPrivate(): GivenClassesConjunction;

    public function haveModifier(PhpModifier $modifier): GivenClassesConjunction;

    public function doNotHaveModifier(PhpModifier $modifier): GivenClassesConjunction;

    public function areFinal(): GivenClassesConjunction;

    public function areNotFinal(): GivenClassesConjunction;

    public function areAbstract(): GivenClassesConjunction;

    public function areNotAbstract(): GivenClassesConjunction;

    public function areReadonly(): GivenClassesConjunction;

    public function areNotReadonly(): GivenClassesConjunction;

    // ------------------------------------------------------------ class kind

    public function areInterfaces(): GivenClassesConjunction;

    public function areNotInterfaces(): GivenClassesConjunction;

    public function areEnums(): GivenClassesConjunction;

    public function areNotEnums(): GivenClassesConjunction;

    public function areTraits(): GivenClassesConjunction;

    public function areNotTraits(): GivenClassesConjunction;

    public function areAnonymousClasses(): GivenClassesConjunction;

    public function areNotAnonymousClasses(): GivenClassesConjunction;

    // ------------------------------------------------------------ annotations / attributes

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction;

    // ------------------------------------------------------------ containment

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpMember> $predicate
     */
    public function containAnyMembersThat(DescribedPredicate $predicate): GivenClassesConjunction;

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpMethod> $predicate
     */
    public function containAnyMethodsThat(DescribedPredicate $predicate): GivenClassesConjunction;

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpProperty> $predicate
     */
    public function containAnyFieldsThat(DescribedPredicate $predicate): GivenClassesConjunction;
}
