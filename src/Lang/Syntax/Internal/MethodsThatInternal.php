<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpMethodPredicates;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMethodsConjunction;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShould;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsThat;

/**
 * Concrete predicate-side builder for the methods subject. Same pattern as
 * `MembersThatInternal`; member-level predicates are lifted via
 * `PredicateAdapters::memberPredicateAsMethodPredicate()`.
 *
 * @internal
 */
final class MethodsThatInternal implements MethodsThat, GivenMethodsConjunction
{
    /**
     * @param ClassesTransformer<PhpMethod> $transformer
     * @param DescribedPredicate<PhpMethod>|null $accumulated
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
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    private function apply(DescribedPredicate $predicate): GivenMethodsConjunction
    {
        if ($this->accumulated === null) {
            return new self($this->transformer, $this->priority, $predicate, 'and', $this->negateConditions);
        }
        $combined = $this->nextOp === 'or'
            ? $this->accumulated->or($predicate)
            : $this->accumulated->and($predicate);
        return new self($this->transformer, $this->priority, $combined, 'and', $this->negateConditions);
    }

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpMember> $memberPredicate
     */
    private function applyMember(DescribedPredicate $memberPredicate): GivenMethodsConjunction
    {
        return $this->apply(PredicateAdapters::memberPredicateAsMethodPredicate($memberPredicate));
    }

    #[\Override]
    public function and(): MethodsThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'and', $this->negateConditions);
    }

    #[\Override]
    public function or(): MethodsThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'or', $this->negateConditions);
    }

    #[\Override]
    public function should(): MethodsShould
    {
        $transformer = $this->accumulated === null
            ? $this->transformer
            : $this->transformer->that($this->accumulated);
        return new MethodsShouldInternal($transformer, [], $this->priority, $this->negateConditions);
    }

    // ------------------------------------------------------------ MethodsThat methods (member-shared)

    #[\Override] public function byFilter(DescribedPredicate $predicate): GivenMethodsConjunction { return $this->apply($predicate); }

    #[\Override] public function haveName(string $name): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::name($name)); }
    #[\Override] public function doNotHaveName(string $name): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function doNotHaveFullName(string $fullName): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function arePublic(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isPublic()); }
    #[\Override] public function areNotPublic(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function areProtected(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isProtected()); }
    #[\Override] public function areNotProtected(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function arePrivate(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function areNotPrivate(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function doNotHaveModifier(PhpModifier $modifier): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function areStatic(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isStatic()); }
    #[\Override] public function areNotStatic(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function areFinal(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isFinal()); }
    #[\Override] public function areNotFinal(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isFinal()->negate()); }
    #[\Override] public function areAbstract(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isAbstract()); }
    #[\Override] public function areNotAbstract(): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::isAbstract()->negate()); }

    #[\Override] public function areConstructors(): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::isConstructor()); }
    #[\Override] public function areNotConstructors(): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::isConstructor()->negate()); }
    #[\Override] public function areMagicMethods(): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::isMagic()); }
    #[\Override] public function areNotMagicMethods(): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::isMagic()->negate()); }

    #[\Override] public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function areDeclaredIn(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function areNotDeclaredIn(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenMethodsConjunction { return $this->applyMember(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    // ------------------------------------------------------------ method-specific

    #[\Override] public function haveRawReturnType(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::rawReturnType($type)); }
    #[\Override] public function doNotHaveRawReturnType(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::rawReturnType($type)->negate()); }
    #[\Override] public function haveRawParameterTypes(array $parameterTypes): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::rawParameterTypes($parameterTypes)); }
    #[\Override] public function doNotHaveRawParameterTypes(array $parameterTypes): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::rawParameterTypes($parameterTypes)->negate()); }
    #[\Override] public function haveAnyParameterThat(DescribedPredicate $predicate): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::anyParameterThat($predicate)); }
    #[\Override] public function haveAllParameters(DescribedPredicate $predicate): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::allParameters($predicate)); }
    #[\Override] public function declareThrowableOfType(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::declaresThrowableOfType($type)); }
    #[\Override] public function doNotDeclareThrowableOfType(string|DescribedPredicate $type): GivenMethodsConjunction { return $this->apply(PhpMethodPredicates::declaresThrowableOfType($type)->negate()); }
}
