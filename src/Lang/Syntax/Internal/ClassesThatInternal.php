<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesShould;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesThat;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClassesConjunction;

/**
 * Concrete predicate-side builder for the classes subject. Accumulates
 * predicates internally with the right AND/OR conjunction; only on `should()`
 * does the combined predicate get pushed into the transformer's `that()`.
 *
 * @internal
 */
final class ClassesThatInternal implements ClassesThat, GivenClassesConjunction
{
    /**
     * @param ClassesTransformer<PhpClassLike> $transformer
     * @param DescribedPredicate<PhpClassLike>|null $accumulated combined predicate so far
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly ?DescribedPredicate $accumulated = null,
        private readonly string $nextOp = 'and',
        private readonly bool $negateConditions = false,
    ) {
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     */
    private function apply(DescribedPredicate $predicate): GivenClassesConjunction
    {
        if ($this->accumulated === null) {
            return new self($this->transformer, $this->priority, $predicate, 'and', $this->negateConditions);
        }
        $combined = $this->nextOp === 'or'
            ? $this->accumulated->or($predicate)
            : $this->accumulated->and($predicate);
        return new self($this->transformer, $this->priority, $combined, 'and', $this->negateConditions);
    }

    #[\Override]
    public function and(): ClassesThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'and', $this->negateConditions);
    }

    #[\Override]
    public function or(): ClassesThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'or', $this->negateConditions);
    }

    #[\Override]
    public function should(): ClassesShould
    {
        $transformer = $this->accumulated === null
            ? $this->transformer
            : $this->transformer->that($this->accumulated);
        return new ClassesShouldInternal($transformer, [], $this->priority, $this->negateConditions);
    }

    // ------------------------------------------------------------ ClassesThat methods

    #[\Override] public function byFilter(DescribedPredicate $predicate): GivenClassesConjunction { return $this->apply($predicate); }

    #[\Override] public function haveName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::name($name)); }
    #[\Override] public function doNotHaveName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::nameContaining($infix)->negate()); }

    #[\Override] public function haveSimpleName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleName($name)); }
    #[\Override] public function doNotHaveSimpleName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleName($name)->negate()); }
    #[\Override] public function haveSimpleNameStartingWith(string $prefix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameStartingWith($prefix)); }
    #[\Override] public function haveSimpleNameNotStartingWith(string $prefix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameStartingWith($prefix)->negate()); }
    #[\Override] public function haveSimpleNameEndingWith(string $suffix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameEndingWith($suffix)); }
    #[\Override] public function haveSimpleNameNotEndingWith(string $suffix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameEndingWith($suffix)->negate()); }
    #[\Override] public function haveSimpleNameContaining(string $infix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameContaining($infix)); }
    #[\Override] public function haveSimpleNameNotContaining(string $infix): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::simpleNameContaining($infix)->negate()); }

    #[\Override] public function haveFullyQualifiedName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::fullName($name)); }
    #[\Override] public function doNotHaveFullyQualifiedName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::fullName($name)->negate()); }
    #[\Override] public function haveFullName(string $name): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::fullName($name)); }
    #[\Override] public function haveFullNameMatching(string $regex): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function resideInANamespace(string $namespaceIdentifier): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::resideInNamespace($namespaceIdentifier)); }
    #[\Override] public function resideInAnyNamespace(string ...$namespaceIdentifiers): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::resideInAnyNamespace(...$namespaceIdentifiers)); }
    #[\Override] public function resideOutsideOfNamespace(string $namespaceIdentifier): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::resideOutsideOfNamespace($namespaceIdentifier)); }
    #[\Override] public function resideOutsideOfNamespaces(string ...$namespaceIdentifiers): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::resideOutsideOfNamespaces(...$namespaceIdentifiers)); }
    #[\Override] public function resideInAPackage(string $namespaceIdentifier): GivenClassesConjunction { return $this->resideInANamespace($namespaceIdentifier); }
    #[\Override] public function resideInAnyPackage(string ...$namespaceIdentifiers): GivenClassesConjunction { return $this->resideInAnyNamespace(...$namespaceIdentifiers); }
    #[\Override] public function resideOutsideOfPackage(string $namespaceIdentifier): GivenClassesConjunction { return $this->resideOutsideOfNamespace($namespaceIdentifier); }
    #[\Override] public function resideOutsideOfPackages(string ...$namespaceIdentifiers): GivenClassesConjunction { return $this->resideOutsideOfNamespaces(...$namespaceIdentifiers); }

    #[\Override] public function areAssignableTo(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::assignableTo($type)); }
    #[\Override] public function areNotAssignableTo(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::assignableTo($type)->negate()); }
    #[\Override] public function areAssignableFrom(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::assignableFrom($type)); }
    #[\Override] public function areNotAssignableFrom(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::assignableFrom($type)->negate()); }
    #[\Override] public function implement(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::implement($type)); }
    #[\Override] public function doNotImplement(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::implement($type)->negate()); }
    #[\Override] public function extend(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::extend($type)); }
    #[\Override] public function doNotExtend(string|DescribedPredicate $type): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::extend($type)->negate()); }
    #[\Override] public function useTrait(string|DescribedPredicate $trait): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::useTrait($trait)); }
    #[\Override] public function doNotUseTrait(string|DescribedPredicate $trait): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::useTrait($trait)->negate()); }
    #[\Override] public function belongToAnyOf(string ...$classes): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::belongToAnyOf(...$classes)); }

    #[\Override] public function arePublic(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isPublic()); }
    #[\Override] public function areNotPublic(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isPublic()->negate()); }
    #[\Override] public function areProtected(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isProtected()); }
    #[\Override] public function areNotProtected(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isProtected()->negate()); }
    #[\Override] public function arePrivate(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isPrivate()); }
    #[\Override] public function areNotPrivate(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::modifier($modifier)); }
    #[\Override] public function doNotHaveModifier(PhpModifier $modifier): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::modifier($modifier)->negate()); }
    #[\Override] public function areFinal(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isFinal()); }
    #[\Override] public function areNotFinal(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isFinal()->negate()); }
    #[\Override] public function areAbstract(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isAbstract()); }
    #[\Override] public function areNotAbstract(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isAbstract()->negate()); }
    #[\Override] public function areReadonly(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isReadonly()); }
    #[\Override] public function areNotReadonly(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isReadonly()->negate()); }

    #[\Override] public function areInterfaces(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isInterface()); }
    #[\Override] public function areNotInterfaces(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isInterface()->negate()); }
    #[\Override] public function areEnums(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isEnum()); }
    #[\Override] public function areNotEnums(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isEnum()->negate()); }
    #[\Override] public function areTraits(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isTrait()); }
    #[\Override] public function areNotTraits(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isTrait()->negate()); }
    #[\Override] public function areAnonymousClasses(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isAnonymous()); }
    #[\Override] public function areNotAnonymousClasses(): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::isAnonymous()->negate()); }

    #[\Override] public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::annotatedWith($attribute)); }
    #[\Override] public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function containAnyMembersThat(DescribedPredicate $predicate): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::containAnyMembersThat($predicate)); }
    #[\Override] public function containAnyMethodsThat(DescribedPredicate $predicate): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::containAnyMethodsThat($predicate)); }
    #[\Override] public function containAnyFieldsThat(DescribedPredicate $predicate): GivenClassesConjunction { return $this->apply(PhpClassLikePredicates::containAnyFieldsThat($predicate)); }
}
