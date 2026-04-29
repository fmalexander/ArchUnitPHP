<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpMemberPredicates;
use ArchUnitPhp\Lang\Conditions\PhpMethodPredicates;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Internal\DefaultArchRule;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShould;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShouldConjunction;

/**
 * Concrete should-side builder for the methods subject.
 *
 * @internal
 */
final class MethodsShouldInternal implements MethodsShould, MethodsShouldConjunction
{
    /**
     * @param ClassesTransformer<PhpMethod> $transformer
     * @param list<array{op: string, condition: ArchCondition<PhpMethod>}> $clauses
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly array $clauses = [],
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateOuter = false,
    ) {
    }

    /**
     * @param ArchCondition<PhpMethod> $condition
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
     * @param DescribedPredicate<PhpMethod> $predicate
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
        return $this->appendPredicate(PredicateAdapters::memberPredicateAsMethodPredicate($memberPredicate));
    }

    /**
     * @param ArchCondition<PhpMember> $memberCondition
     */
    private function appendMemberCondition(ArchCondition $memberCondition): self
    {
        return $this->append(MemberConditionAdapters::asMethodCondition($memberCondition));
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
    public function andShould(): MethodsShould
    {
        return new self($this->transformer, $this->clauses, $this->priority, $this->negateOuter);
    }

    #[\Override]
    public function orShould(): MethodsShould
    {
        return new MethodsShouldOrInternal($this);
    }

    /**
     * @param ArchCondition<PhpMethod> $condition
     * @internal
     */
    public function orAppend(ArchCondition $condition): MethodsShouldConjunction
    {
        return $this->append($condition, op: 'or');
    }

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     * @internal
     */
    public function orAppendPredicate(DescribedPredicate $predicate): MethodsShouldConjunction
    {
        return $this->orAppend(ArchConditions::fromPredicate($predicate));
    }

    /**
     * @param DescribedPredicate<PhpMember> $memberPredicate
     * @internal
     */
    public function orAppendMemberPredicate(DescribedPredicate $memberPredicate): MethodsShouldConjunction
    {
        return $this->orAppendPredicate(PredicateAdapters::memberPredicateAsMethodPredicate($memberPredicate));
    }

    // ------------------------------------------------------------ MethodsShould (and-mode)

    #[\Override] public function byCondition(ArchCondition $condition): MethodsShouldConjunction { return $this->append($condition); }

    #[\Override] public function haveName(string $name): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::name($name)); }
    #[\Override] public function notHaveName(string $name): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::name($name)->negate()); }
    #[\Override] public function haveNameMatching(string $regex): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameMatching($regex)); }
    #[\Override] public function haveNameNotMatching(string $regex): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameMatching($regex)->negate()); }
    #[\Override] public function haveNameStartingWith(string $prefix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)); }
    #[\Override] public function haveNameNotStartingWith(string $prefix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameStartingWith($prefix)->negate()); }
    #[\Override] public function haveNameEndingWith(string $suffix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)); }
    #[\Override] public function haveNameNotEndingWith(string $suffix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameEndingWith($suffix)->negate()); }
    #[\Override] public function haveNameContaining(string $infix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameContaining($infix)); }
    #[\Override] public function haveNameNotContaining(string $infix): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::nameContaining($infix)->negate()); }
    #[\Override] public function haveFullName(string $fullName): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullName($fullName)); }
    #[\Override] public function notHaveFullName(string $fullName): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullName($fullName)->negate()); }
    #[\Override] public function haveFullNameMatching(string $regex): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)); }
    #[\Override] public function haveFullNameNotMatching(string $regex): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::fullNameMatching($regex)->negate()); }

    #[\Override] public function bePublic(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPublic()); }
    #[\Override] public function notBePublic(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPublic()->negate()); }
    #[\Override] public function beProtected(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isProtected()); }
    #[\Override] public function notBeProtected(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isProtected()->negate()); }
    #[\Override] public function bePrivate(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPrivate()); }
    #[\Override] public function notBePrivate(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isPrivate()->negate()); }
    #[\Override] public function haveModifier(PhpModifier $modifier): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::modifier($modifier)); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::modifier($modifier)->negate()); }
    #[\Override] public function beStatic(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isStatic()); }
    #[\Override] public function notBeStatic(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isStatic()->negate()); }
    #[\Override] public function beFinal(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isFinal()); }
    #[\Override] public function notBeFinal(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isFinal()->negate()); }
    #[\Override] public function beAbstract(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isAbstract()); }
    #[\Override] public function notBeAbstract(): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::isAbstract()->negate()); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::annotatedWith($attribute)->negate()); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::metaAnnotatedWith($attribute)->negate()); }

    #[\Override] public function beDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredIn($type)); }
    #[\Override] public function notBeDeclaredIn(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredIn($type)->negate()); }
    #[\Override] public function beDeclaredInClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->appendMemberPredicate(PhpMemberPredicates::declaredInClassesThat($predicate)); }

    // ------------------------------------------------------------ method-specific

    #[\Override] public function haveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::rawReturnType($type)); }
    #[\Override] public function notHaveRawReturnType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::rawReturnType($type)->negate()); }
    #[\Override] public function haveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::rawParameterTypes($parameterTypes)); }
    #[\Override] public function notHaveRawParameterTypes(array $parameterTypes): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::rawParameterTypes($parameterTypes)->negate()); }
    #[\Override] public function declareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::declaresThrowableOfType($type)); }
    #[\Override] public function notDeclareThrowableOfType(string|DescribedPredicate $type): MethodsShouldConjunction { return $this->appendPredicate(PhpMethodPredicates::declaresThrowableOfType($type)->negate()); }

    // ------------------------------------------------------------ access conditions

    #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->appendMemberCondition(ArchConditions::beAccessedByClassesThatMember($predicate)); }
    #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->appendMemberCondition(ArchConditions::onlyBeAccessedByClassesThatMember($predicate)); }
    #[\Override] public function beAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->appendMemberCondition(ArchConditions::beAccessedByMethodsThat($predicate)); }
    #[\Override] public function notBeAccessedByMethodsThat(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->appendMemberCondition(ArchConditions::never(ArchConditions::beAccessedByMethodsThat($predicate))); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): MethodsShouldConjunction { return $this->append(ArchConditions::containNumberOfMethods($predicate)); }
}
