<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpPropertyPredicates;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShould;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsThat;
use ArchUnitPhp\Lang\Syntax\Elements\GivenFieldsConjunction;

/**
 * Concrete predicate-side builder for the fields/properties subject.
 *
 * @internal
 */
final class FieldsThatInternal implements FieldsThat, GivenFieldsConjunction
{
    /**
     * @param ClassesTransformer<PhpProperty> $transformer
     * @param DescribedPredicate<PhpProperty>|null $accumulated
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
     * @param DescribedPredicate<PhpProperty> $predicate
     */
    private function apply(DescribedPredicate $predicate): GivenFieldsConjunction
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
    private function applyMember(DescribedPredicate $memberPredicate): GivenFieldsConjunction
    {
        return $this->apply(PredicateAdapters::memberPredicateAsPropertyPredicate($memberPredicate));
    }

    #[\Override]
    public function and(): FieldsThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'and', $this->negateConditions);
    }

    #[\Override]
    public function or(): FieldsThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'or', $this->negateConditions);
    }

    #[\Override]
    public function should(): FieldsShould
    {
        $transformer = $this->accumulated === null
            ? $this->transformer
            : $this->transformer->that($this->accumulated);
        return new FieldsShouldInternal($transformer, [], $this->priority, $this->negateConditions);
    }

    // ------------------------------------------------------------ FieldsThat methods (member-shared)

    #[\Override] public function byFilter(DescribedPredicate $predicate): GivenFieldsConjunction { return $this->apply($predicate); }

    #[\Override] public function haveName(string $name): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::name($name)); }
    #[\Override] public function doNotHaveName(string $name): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function doNotHaveFullName(string $fullName): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function arePublic(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isPublic()); }
    #[\Override] public function areNotPublic(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function areProtected(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isProtected()); }
    #[\Override] public function areNotProtected(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function arePrivate(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function areNotPrivate(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function doNotHaveModifier(PhpModifier $modifier): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function areStatic(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isStatic()); }
    #[\Override] public function areNotStatic(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function areFinal(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isFinal()); }
    #[\Override] public function areNotFinal(): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::isFinal()->negate()); }

    #[\Override] public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function areDeclaredIn(string|DescribedPredicate $type): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function areNotDeclaredIn(string|DescribedPredicate $type): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenFieldsConjunction { return $this->applyMember(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    // ------------------------------------------------------------ field-specific

    #[\Override] public function haveRawType(string|DescribedPredicate $type): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::rawType($type)); }
    #[\Override] public function doNotHaveRawType(string|DescribedPredicate $type): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::rawType($type)->negate()); }
    #[\Override] public function areReadonly(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isReadonly()); }
    #[\Override] public function areNotReadonly(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isReadonly()->negate()); }
    #[\Override] public function arePromoted(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isPromoted()); }
    #[\Override] public function areNotPromoted(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isPromoted()->negate()); }
    #[\Override] public function areHooked(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isHooked()); }
    #[\Override] public function areNotHooked(): GivenFieldsConjunction { return $this->apply(PhpPropertyPredicates::isHooked()->negate()); }
}
