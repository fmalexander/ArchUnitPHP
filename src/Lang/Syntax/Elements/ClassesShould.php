<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;

/**
 * Should-side of `classes().should()`. Each method captures a condition the
 * filtered classes must satisfy and returns a `ClassesShouldConjunction` for
 * further chaining or terminal access. Mirrors
 * `lang/syntax/elements/ClassesShould.java`.
 */
interface ClassesShould
{
    /**
     * Apply an arbitrary `ArchCondition<PhpClassLike>`. Use the named methods
     * where possible; this is the escape hatch.
     *
     * @param ArchCondition<PhpClassLike> $condition
     */
    public function byCondition(ArchCondition $condition): ClassesShouldConjunction;

    // ------------------------------------------------------------ names

    public function haveSimpleName(string $name): ClassesShouldConjunction;

    public function haveSimpleNameStartingWith(string $prefix): ClassesShouldConjunction;

    public function haveSimpleNameEndingWith(string $suffix): ClassesShouldConjunction;

    public function haveSimpleNameContaining(string $infix): ClassesShouldConjunction;

    public function haveNameMatching(string $regex): ClassesShouldConjunction;

    public function haveFullyQualifiedName(string $name): ClassesShouldConjunction;

    // ------------------------------------------------------------ namespace

    public function resideInANamespace(string $namespaceIdentifier): ClassesShouldConjunction;

    public function resideOutsideOfNamespace(string $namespaceIdentifier): ClassesShouldConjunction;

    public function resideInAPackage(string $namespaceIdentifier): ClassesShouldConjunction;

    public function resideOutsideOfPackage(string $namespaceIdentifier): ClassesShouldConjunction;

    // ------------------------------------------------------------ visibility / modifiers

    public function bePublic(): ClassesShouldConjunction;

    public function notBePublic(): ClassesShouldConjunction;

    public function beProtected(): ClassesShouldConjunction;

    public function notBeProtected(): ClassesShouldConjunction;

    public function bePrivate(): ClassesShouldConjunction;

    public function notBePrivate(): ClassesShouldConjunction;

    public function beFinal(): ClassesShouldConjunction;

    public function notBeFinal(): ClassesShouldConjunction;

    public function beAbstract(): ClassesShouldConjunction;

    public function notBeAbstract(): ClassesShouldConjunction;

    public function beReadonly(): ClassesShouldConjunction;

    public function notBeReadonly(): ClassesShouldConjunction;

    public function haveModifier(PhpModifier $modifier): ClassesShouldConjunction;

    public function notHaveModifier(PhpModifier $modifier): ClassesShouldConjunction;

    // ------------------------------------------------------------ kind

    public function beAnInterface(): ClassesShouldConjunction;

    public function notBeAnInterface(): ClassesShouldConjunction;

    public function beAnEnum(): ClassesShouldConjunction;

    public function notBeAnEnum(): ClassesShouldConjunction;

    public function beATrait(): ClassesShouldConjunction;

    public function notBeATrait(): ClassesShouldConjunction;

    // ------------------------------------------------------------ annotations / attributes

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     */
    public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction;

    // ------------------------------------------------------------ inheritance / structure

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function implement(string|DescribedPredicate $type): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notImplement(string|DescribedPredicate $type): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function extend(string|DescribedPredicate $type): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function notExtend(string|DescribedPredicate $type): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $trait
     */
    public function useTrait(string|DescribedPredicate $trait): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $trait
     */
    public function notUseTrait(string|DescribedPredicate $trait): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function beAssignableTo(string|DescribedPredicate $type): ClassesShouldConjunction;

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     */
    public function beAssignableFrom(string|DescribedPredicate $type): ClassesShouldConjunction;

    // ------------------------------------------------------------ access / dependency conditions

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function dependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function notDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function transitivelyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function accessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function notAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function beAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    public function onlyHaveDependentClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction;
}
