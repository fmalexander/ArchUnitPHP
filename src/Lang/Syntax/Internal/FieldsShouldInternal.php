<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpPropertyPredicates;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Internal\DefaultArchRule;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShould;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShouldConjunction;

/**
 * Concrete should-side builder for the fields/properties subject.
 *
 * @internal
 */
final class FieldsShouldInternal implements FieldsShould, FieldsShouldConjunction
{
    /**
     * @param ClassesTransformer<PhpProperty> $transformer
     * @param list<array{op: string, condition: ArchCondition<PhpProperty>}> $clauses
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly array $clauses = [],
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateOuter = false,
    ) {
    }

    /**
     * @param ArchCondition<PhpProperty> $condition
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

    /**
     * @param DescribedPredicate<PhpProperty> $predicate
     */
    private function appendPredicate(DescribedPredicate $predicate): self
    {
        return $this->append(ArchConditions::fromPredicate($predicate));
    }

    /**
     * @param DescribedPredicate<PhpMember> $memberPredicate
     */
    private function appendMemberPredicate(DescribedPredicate $memberPredicate): self
    {
        return $this->appendPredicate(PredicateAdapters::memberPredicateAsPropertyPredicate($memberPredicate));
    }

    /**
     * @param ArchCondition<PhpMember> $memberCondition
     */
    private function appendMemberCondition(ArchCondition $memberCondition): self
    {
        return $this->append(MemberConditionAdapters::asPropertyCondition($memberCondition));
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
    public function andShould(): FieldsShould
    {
        return new self($this->transformer, $this->clauses, $this->priority, $this->negateOuter);
    }

    #[\Override]
    public function orShould(): FieldsShould
    {
        return new FieldsShouldOrInternal($this);
    }

    /**
     * @param ArchCondition<PhpProperty> $condition
     * @internal
     */
    public function orAppend(ArchCondition $condition): FieldsShouldConjunction
    {
        return $this->append($condition, op: 'or');
    }

    /**
     * @param DescribedPredicate<PhpProperty> $predicate
     * @internal
     */
    public function orAppendPredicate(DescribedPredicate $predicate): FieldsShouldConjunction
    {
        return $this->orAppend(ArchConditions::fromPredicate($predicate));
    }

    /**
     * @param DescribedPredicate<PhpMember> $memberPredicate
     * @internal
     */
    public function orAppendMemberPredicate(DescribedPredicate $memberPredicate): FieldsShouldConjunction
    {
        return $this->orAppendPredicate(PredicateAdapters::memberPredicateAsPropertyPredicate($memberPredicate));
    }

    // ------------------------------------------------------------ FieldsShould (and-mode)

    #[\Override] public function byCondition(ArchCondition $condition): FieldsShouldConjunction { return $this->append($condition); }

    #[\Override] public function haveName(string $name): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::name($name)); }
    #[\Override] public function notHaveName(string $name): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function notHaveFullName(string $fullName): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function bePublic(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPublic()); }
    #[\Override] public function notBePublic(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function beProtected(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isProtected()); }
    #[\Override] public function notBeProtected(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function bePrivate(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function notBePrivate(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function beStatic(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isStatic()); }
    #[\Override] public function notBeStatic(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function beFinal(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isFinal()); }
    #[\Override] public function notBeFinal(): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isFinal()->negate()); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    // ------------------------------------------------------------ field-specific

    #[\Override] public function haveRawType(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::rawType($type)); }
    #[\Override] public function notHaveRawType(string|DescribedPredicate $type): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::rawType($type)->negate()); }
    #[\Override] public function beReadonly(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isReadonly()); }
    #[\Override] public function notBeReadonly(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isReadonly()->negate()); }
    #[\Override] public function bePromoted(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isPromoted()); }
    #[\Override] public function notBePromoted(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isPromoted()->negate()); }
    #[\Override] public function beHooked(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isHooked()); }
    #[\Override] public function notBeHooked(): FieldsShouldConjunction { return $this->appendPredicate(PhpPropertyPredicates::isHooked()->negate()); }

    // ------------------------------------------------------------ access conditions

    #[\Override] public function beAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->appendMemberCondition(ArchConditions::beAccessedByMethodsThat($predicate)); }
    #[\Override] public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->appendMemberCondition(ArchConditions::never(ArchConditions::beAccessedByMethodsThat($predicate))); }
    #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->appendMemberCondition(ArchConditions::beAccessedByClassesThatMember($predicate)); }
    #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->appendMemberCondition(ArchConditions::onlyBeAccessedByClassesThatMember($predicate)); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): FieldsShouldConjunction { return $this->append(ArchConditions::containNumberOfFields($predicate)); }
}
