<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Internal\DefaultArchRule;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShould;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShouldConjunction;

/**
 * Concrete should-side builder for the members subject. Same pattern as
 * `ClassesShouldInternal`.
 *
 * @internal
 */
final class MembersShouldInternal implements MembersShould, MembersShouldConjunction
{
    /**
     * @param ClassesTransformer<PhpMember> $transformer
     * @param list<array{op: string, condition: ArchCondition<PhpMember>}> $clauses
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly array $clauses = [],
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateOuter = false,
    ) {
    }

    /**
     * @param ArchCondition<PhpMember> $condition
     */
    private function append(ArchCondition $condition, string $op = 'and'): self
    {
        $effective = $this->negateOuter ? ArchConditions::never($condition) : $condition;
        return new self(
            $this->transformer,
            [...$this->clauses, ['op' => $op, 'condition' => $effective]],
            $this->priority,
            $this->negateOuter,
        );
    }

    private function materialize(): ArchRule
    {
        if ($this->clauses === []) {
            throw new \LogicException('No should-clauses present.');
        }
        $combined = $this->clauses[0]['condition'];
        for ($i = 1, $n = count($this->clauses); $i < $n; $i++) {
            $clause = $this->clauses[$i];
            $combined = $clause['op'] === 'or'
                ? $combined->or($clause['condition'])
                : $combined->and($clause['condition']);
        }
        return new DefaultArchRule($this->transformer, $combined, $this->priority);
    }

    // ------------------------------------------------------------ ArchRule + Conjunction

    #[\Override]
    public function check(PhpClasses $classes): void
    {
        $this->materialize()->check($classes);
    }

    #[\Override]
    public function evaluate(PhpClasses $classes): EvaluationResult
    {
        return $this->materialize()->evaluate($classes);
    }

    #[\Override]
    public function because(string $reason): ArchRule
    {
        return $this->materialize()->because($reason);
    }

    #[\Override]
    public function as(string $description, string|int|float ...$args): ArchRule
    {
        return $this->materialize()->as($description, ...$args);
    }

    #[\Override]
    public function allowEmptyShould(bool $allowEmptyShould): ArchRule
    {
        return $this->materialize()->allowEmptyShould($allowEmptyShould);
    }

    #[\Override]
    public function and(ArchRule $other): ArchRule
    {
        return $this->materialize()->and($other);
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->materialize()->getDescription();
    }

    #[\Override]
    public function andShould(): MembersShould
    {
        return new self($this->transformer, $this->clauses, $this->priority, $this->negateOuter);
    }

    #[\Override]
    public function orShould(): MembersShould
    {
        return new MembersShouldOrInternal($this);
    }

    /**
     * @param ArchCondition<PhpMember> $condition
     * @internal
     */
    public function orAppend(ArchCondition $condition): MembersShouldConjunction
    {
        return $this->append($condition, op: 'or');
    }

    // ------------------------------------------------------------ MembersShould (and-mode)

    #[\Override] public function byCondition(ArchCondition $condition): MembersShouldConjunction { return $this->append($condition); }

    #[\Override] public function haveName(string $name): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::name($name))); }
    #[\Override] public function notHaveName(string $name): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::name($name)->negate())); }
    #[\Override] public function haveNameMatching(string $regex): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameMatching($regex))); }
    #[\Override] public function haveNameNotMatching(string $regex): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameMatching($regex)->negate())); }
    #[\Override] public function haveNameStartingWith(string $prefix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameStartingWith($prefix))); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate())); }
    #[\Override] public function haveNameEndingWith(string $suffix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameEndingWith($suffix))); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate())); }
    #[\Override] public function haveNameContaining(string $infix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameContaining($infix))); }
    #[\Override] public function haveNameNotContaining(string $infix): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::nameContaining($infix)->negate())); }
    #[\Override] public function haveFullName(string $fullName): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::fullName($fullName))); }
    #[\Override] public function notHaveFullName(string $fullName): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::fullName($fullName)->negate())); }
    #[\Override] public function haveFullNameMatching(string $regex): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::fullNameMatching($regex))); }
    #[\Override] public function haveFullNameNotMatching(string $regex): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate())); }

    #[\Override] public function bePublic(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isPublic())); }
    #[\Override] public function notBePublic(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isPublic()->negate())); }
    #[\Override] public function beProtected(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isProtected())); }
    #[\Override] public function notBeProtected(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isProtected()->negate())); }
    #[\Override] public function bePrivate(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isPrivate())); }
    #[\Override] public function notBePrivate(): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::isPrivate()->negate())); }
    #[\Override] public function haveModifier(PhpModifier $modifier): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::modifier($modifier))); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::modifier($modifier)->negate())); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::annotatedWith($attribute))); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate())); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute))); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate())); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::declaredIn($type))); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::declaredIn($type)->negate())); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): MembersShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpMemberPredicates::declaredInClassesThat($predicate))); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): MembersShouldConjunction { return $this->append(ArchConditions::containNumberOfMembers($predicate)); }
}
