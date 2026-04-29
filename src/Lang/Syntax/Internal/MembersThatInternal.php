<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMembersConjunction;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShould;
use ArchUnitPhp\Lang\Syntax\Elements\MembersThat;

/**
 * Concrete predicate-side builder for the members subject. Same pattern as
 * `ClassesThatInternal` — accumulate predicates, apply on `should()`.
 *
 * @internal
 */
final class MembersThatInternal implements MembersThat, GivenMembersConjunction
{
    /**
     * @param ClassesTransformer<PhpMember> $transformer
     * @param DescribedPredicate<PhpMember>|null $accumulated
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
     * @param DescribedPredicate<PhpMember> $predicate
     */
    private function apply(DescribedPredicate $predicate): GivenMembersConjunction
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
    public function and(): MembersThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'and', $this->negateConditions);
    }

    #[\Override]
    public function or(): MembersThat
    {
        return new self($this->transformer, $this->priority, $this->accumulated, 'or', $this->negateConditions);
    }

    #[\Override]
    public function should(): MembersShould
    {
        $transformer = $this->accumulated === null
            ? $this->transformer
            : $this->transformer->that($this->accumulated);
        return new MembersShouldInternal($transformer, [], $this->priority, $this->negateConditions);
    }

    // ------------------------------------------------------------ MembersThat methods

    #[\Override] public function byFilter(DescribedPredicate $predicate): GivenMembersConjunction { return $this->apply($predicate); }

    #[\Override] public function haveName(string $name): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::name($name)); }
    #[\Override] public function doNotHaveName(string $name): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function doNotHaveFullName(string $fullName): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function arePublic(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isPublic()); }
    #[\Override] public function areNotPublic(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function areProtected(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isProtected()); }
    #[\Override] public function areNotProtected(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function arePrivate(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function areNotPrivate(): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function doNotHaveModifier(PhpModifier $modifier): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::modifier($modifier)->negate()); }

    #[\Override] public function areAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function areNotAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function areMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function areNotMetaAnnotatedWith(string|DescribedPredicate $attribute): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function areDeclaredIn(string|DescribedPredicate $type): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function areNotDeclaredIn(string|DescribedPredicate $type): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function areDeclaredInClassesThat(DescribedPredicate $predicate): GivenMembersConjunction { return $this->apply(PhpMemberPredicates::declaredInClassesThat($predicate)); }
}
