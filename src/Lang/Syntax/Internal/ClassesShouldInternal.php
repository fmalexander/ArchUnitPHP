<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Conditions\PhpClassLikePredicates;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Internal\DefaultArchRule;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesShould;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesShouldConjunction;
use ArchUnitPhp\Lang\Syntax\Elements\OnlyBeAccessedClause;

/**
 * Concrete should-side builder for the classes subject. Acts as both
 * `ClassesShould` (every method captures a condition and returns `$this`) and
 * `ClassesShouldConjunction` (it is also an `ArchRule` — all the wiring lives
 * in `materialize()`).
 *
 * @internal
 */
final class ClassesShouldInternal implements ClassesShould, ClassesShouldConjunction
{
    /**
     * @param ClassesTransformer<PhpClassLike> $transformer
     * @param list<array{op: string, condition: ArchCondition<PhpClassLike>}> $clauses
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly array $clauses = [],
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateOuter = false,
    ) {
    }

    /**
     * @param ArchCondition<PhpClassLike> $condition
     */
    private function append(ArchCondition $condition, string $op = 'and'): self
    {
        $effective = $this->negateOuter ? ArchConditions::never($condition) : $condition;
        return new self(
            $this->transformer,
            [...$this->clauses, ['op' => $op, 'condition' => $effective]],
            $this->priority,
            // For `noClasses()`, every appended condition (including those
            // chained via `andShould()`) is negated. Keep the flag sticky.
            negateOuter: $this->negateOuter,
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
    public function andShould(): ClassesShould
    {
        // Preserve `negateOuter` so subsequent clauses captured via the new
        // builder are still negated when the original chain came through
        // `noClasses()`. The conjunction itself is AND-shaped via `append()`
        // — the second clause continues to be wrapped in `never()`, matching
        // the per-clause negation model.
        return new self($this->transformer, $this->clauses, $this->priority, $this->negateOuter);
    }

    #[\Override]
    public function orShould(): ClassesShould
    {
        // Tag the next clause as OR-joined.
        return new class($this) implements ClassesShould {
            public function __construct(private readonly ClassesShouldInternal $parent)
            {
            }

            #[\Override]
            public function byCondition(ArchCondition $condition): ClassesShouldConjunction
            {
                return $this->parent->orAppend($condition);
            }

            // Delegate every named method back to `byCondition()` via the parent's
            // own implementation, but with op='or'. We do this by leveraging
            // the parent's append in or-mode.
            #[\Override] public function haveSimpleName(string $name): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleName($name))); }
            #[\Override] public function haveSimpleNameStartingWith(string $prefix): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameStartingWith($prefix))); }
            #[\Override] public function haveSimpleNameEndingWith(string $suffix): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameEndingWith($suffix))); }
            #[\Override] public function haveSimpleNameContaining(string $infix): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameContaining($infix))); }
            #[\Override] public function haveNameMatching(string $regex): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::nameMatching($regex))); }
            #[\Override] public function haveFullyQualifiedName(string $name): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::fullName($name))); }
            #[\Override] public function resideInANamespace(string $namespaceIdentifier): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::resideInNamespace($namespaceIdentifier))); }
            #[\Override] public function resideOutsideOfNamespace(string $namespaceIdentifier): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::resideOutsideOfNamespace($namespaceIdentifier))); }
            #[\Override] public function resideInAPackage(string $namespaceIdentifier): ClassesShouldConjunction { return $this->resideInANamespace($namespaceIdentifier); }
            #[\Override] public function resideOutsideOfPackage(string $namespaceIdentifier): ClassesShouldConjunction { return $this->resideOutsideOfNamespace($namespaceIdentifier); }
            #[\Override] public function bePublic(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isPublic())); }
            #[\Override] public function notBePublic(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isPublic()->negate())); }
            #[\Override] public function beProtected(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isProtected())); }
            #[\Override] public function notBeProtected(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isProtected()->negate())); }
            #[\Override] public function bePrivate(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isPrivate())); }
            #[\Override] public function notBePrivate(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isPrivate()->negate())); }
            #[\Override] public function beFinal(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isFinal())); }
            #[\Override] public function notBeFinal(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isFinal()->negate())); }
            #[\Override] public function beAbstract(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isAbstract())); }
            #[\Override] public function notBeAbstract(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isAbstract()->negate())); }
            #[\Override] public function beReadonly(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isReadonly())); }
            #[\Override] public function notBeReadonly(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isReadonly()->negate())); }
            #[\Override] public function haveModifier(PhpModifier $modifier): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::modifier($modifier))); }
            #[\Override] public function notHaveModifier(PhpModifier $modifier): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::modifier($modifier)->negate())); }
            #[\Override] public function beAnInterface(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isInterface())); }
            #[\Override] public function notBeAnInterface(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isInterface()->negate())); }
            #[\Override] public function beAnEnum(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isEnum())); }
            #[\Override] public function notBeAnEnum(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isEnum()->negate())); }
            #[\Override] public function beATrait(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isTrait())); }
            #[\Override] public function notBeATrait(): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::isTrait()->negate())); }
            #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::annotatedWith($attribute))); }
            #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::annotatedWith($attribute)->negate())); }
            #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::metaAnnotatedWith($attribute))); }
            #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::metaAnnotatedWith($attribute)->negate())); }
            #[\Override] public function implement(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::implement($type))); }
            #[\Override] public function notImplement(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::implement($type)->negate())); }
            #[\Override] public function extend(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::extend($type))); }
            #[\Override] public function notExtend(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::extend($type)->negate())); }
            #[\Override] public function useTrait(string|DescribedPredicate $trait): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::useTrait($trait))); }
            #[\Override] public function notUseTrait(string|DescribedPredicate $trait): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::useTrait($trait)->negate())); }
            #[\Override] public function beAssignableTo(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::assignableTo($type))); }
            #[\Override] public function beAssignableFrom(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::fromPredicate(PhpClassLikePredicates::assignableFrom($type))); }
            #[\Override] public function dependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::dependOnClassesThat($predicate)); }
            #[\Override] public function onlyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyDependOnClassesThat($predicate)); }
            #[\Override] public function notDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::notDependOnClassesThat($predicate)); }
            #[\Override] public function transitivelyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::transitivelyDependOnClassesThat($predicate)); }
            #[\Override] public function accessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::accessClassesThat($predicate)); }
            #[\Override] public function onlyAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyAccessClassesThat($predicate)); }
            #[\Override] public function notAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::notAccessClassesThat($predicate)); }
            #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::beAccessedByClassesThat($predicate)); }
            #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyBeAccessedByClassesThat($predicate)); }
            #[\Override] public function onlyHaveDependentClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyHaveDependentClassesThat($predicate)); }
            #[\Override] public function accessTargetWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::accessTargetWhere($predicate)); }
            #[\Override] public function accessFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::accessFieldsWhere($predicate)); }
            #[\Override] public function getFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::getFieldsWhere($predicate)); }
            #[\Override] public function setFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::setFieldsWhere($predicate)); }
            #[\Override] public function callMethodWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::callMethodWhere($predicate)); }
            #[\Override] public function callConstructorWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::callConstructorWhere($predicate)); }
            #[\Override] public function onlyAccessFieldsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyAccessFieldsThat($predicate)); }
            #[\Override] public function callMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::callMethodsThat($predicate)); }
            #[\Override] public function onlyCallMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyCallMethodsThat($predicate)); }
            #[\Override] public function callConstructorsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::callConstructorsThat($predicate)); }
            #[\Override] public function onlyCallConstructorsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyCallConstructorsThat($predicate)); }
            #[\Override] public function callCodeUnitsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::callCodeUnitsThat($predicate)); }
            #[\Override] public function onlyCallCodeUnitsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyCallCodeUnitsThat($predicate)); }
            #[\Override] public function onlyAccessMembersThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::onlyAccessMembersThat($predicate)); }
            #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->parent->orAppend(ArchConditions::containNumberOfClasses($predicate)); }
            #[\Override]
            public function onlyBeAccessed(): OnlyBeAccessedClause
            {
                throw new \LogicException('onlyBeAccessed() is not supported in orShould() chains; use onlyBeAccessedByClassesThat(predicate) directly.');
            }
        };
    }

    /**
     * @param ArchCondition<PhpClassLike> $condition
     * @internal Used by the inner orShould-builder.
     */
    public function orAppend(ArchCondition $condition): ClassesShouldConjunction
    {
        return $this->append($condition, op: 'or');
    }

    // ------------------------------------------------------------ ClassesShould (and-mode)

    #[\Override] public function byCondition(ArchCondition $condition): ClassesShouldConjunction { return $this->append($condition); }

    #[\Override] public function haveSimpleName(string $name): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleName($name))); }
    #[\Override] public function haveSimpleNameStartingWith(string $prefix): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameStartingWith($prefix))); }
    #[\Override] public function haveSimpleNameEndingWith(string $suffix): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameEndingWith($suffix))); }
    #[\Override] public function haveSimpleNameContaining(string $infix): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::simpleNameContaining($infix))); }
    #[\Override] public function haveNameMatching(string $regex): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::nameMatching($regex))); }
    #[\Override] public function haveFullyQualifiedName(string $name): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::fullName($name))); }

    #[\Override] public function resideInANamespace(string $namespaceIdentifier): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::resideInNamespace($namespaceIdentifier))); }
    #[\Override] public function resideOutsideOfNamespace(string $namespaceIdentifier): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::resideOutsideOfNamespace($namespaceIdentifier))); }
    #[\Override] public function resideInAPackage(string $namespaceIdentifier): ClassesShouldConjunction { return $this->resideInANamespace($namespaceIdentifier); }
    #[\Override] public function resideOutsideOfPackage(string $namespaceIdentifier): ClassesShouldConjunction { return $this->resideOutsideOfNamespace($namespaceIdentifier); }

    #[\Override] public function bePublic(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isPublic())); }
    #[\Override] public function notBePublic(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isPublic()->negate())); }
    #[\Override] public function beProtected(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isProtected())); }
    #[\Override] public function notBeProtected(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isProtected()->negate())); }
    #[\Override] public function bePrivate(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isPrivate())); }
    #[\Override] public function notBePrivate(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isPrivate()->negate())); }
    #[\Override] public function beFinal(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isFinal())); }
    #[\Override] public function notBeFinal(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isFinal()->negate())); }
    #[\Override] public function beAbstract(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isAbstract())); }
    #[\Override] public function notBeAbstract(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isAbstract()->negate())); }
    #[\Override] public function beReadonly(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isReadonly())); }
    #[\Override] public function notBeReadonly(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isReadonly()->negate())); }
    #[\Override] public function haveModifier(PhpModifier $modifier): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::modifier($modifier))); }
    #[\Override] public function notHaveModifier(PhpModifier $modifier): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::modifier($modifier)->negate())); }

    #[\Override] public function beAnInterface(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isInterface())); }
    #[\Override] public function notBeAnInterface(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isInterface()->negate())); }
    #[\Override] public function beAnEnum(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isEnum())); }
    #[\Override] public function notBeAnEnum(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isEnum()->negate())); }
    #[\Override] public function beATrait(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isTrait())); }
    #[\Override] public function notBeATrait(): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::isTrait()->negate())); }

    #[\Override] public function beAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::annotatedWith($attribute))); }
    #[\Override] public function notBeAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::annotatedWith($attribute)->negate())); }
    #[\Override] public function beMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::metaAnnotatedWith($attribute))); }
    #[\Override] public function notBeMetaAnnotatedWith(string|DescribedPredicate $attribute): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::metaAnnotatedWith($attribute)->negate())); }

    #[\Override] public function implement(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::implement($type))); }
    #[\Override] public function notImplement(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::implement($type)->negate())); }
    #[\Override] public function extend(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::extend($type))); }
    #[\Override] public function notExtend(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::extend($type)->negate())); }
    #[\Override] public function useTrait(string|DescribedPredicate $trait): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::useTrait($trait))); }
    #[\Override] public function notUseTrait(string|DescribedPredicate $trait): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::useTrait($trait)->negate())); }
    #[\Override] public function beAssignableTo(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::assignableTo($type))); }
    #[\Override] public function beAssignableFrom(string|DescribedPredicate $type): ClassesShouldConjunction { return $this->append(ArchConditions::fromPredicate(PhpClassLikePredicates::assignableFrom($type))); }

    #[\Override] public function dependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::dependOnClassesThat($predicate)); }
    #[\Override] public function onlyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyDependOnClassesThat($predicate)); }
    #[\Override] public function notDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::notDependOnClassesThat($predicate)); }
    #[\Override] public function transitivelyDependOnClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::transitivelyDependOnClassesThat($predicate)); }
    #[\Override] public function accessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::accessClassesThat($predicate)); }
    #[\Override] public function onlyAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyAccessClassesThat($predicate)); }
    #[\Override] public function notAccessClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::notAccessClassesThat($predicate)); }
    #[\Override] public function beAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::beAccessedByClassesThat($predicate)); }
    #[\Override] public function onlyBeAccessedByClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyBeAccessedByClassesThat($predicate)); }
    #[\Override] public function onlyHaveDependentClassesThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyHaveDependentClassesThat($predicate)); }

    #[\Override] public function accessTargetWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::accessTargetWhere($predicate)); }
    #[\Override] public function accessFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::accessFieldsWhere($predicate)); }
    #[\Override] public function getFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::getFieldsWhere($predicate)); }
    #[\Override] public function setFieldsWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::setFieldsWhere($predicate)); }
    #[\Override] public function callMethodWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::callMethodWhere($predicate)); }
    #[\Override] public function callConstructorWhere(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::callConstructorWhere($predicate)); }
    #[\Override] public function onlyAccessFieldsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyAccessFieldsThat($predicate)); }
    #[\Override] public function callMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::callMethodsThat($predicate)); }
    #[\Override] public function onlyCallMethodsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyCallMethodsThat($predicate)); }
    #[\Override] public function callConstructorsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::callConstructorsThat($predicate)); }
    #[\Override] public function onlyCallConstructorsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyCallConstructorsThat($predicate)); }
    #[\Override] public function callCodeUnitsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::callCodeUnitsThat($predicate)); }
    #[\Override] public function onlyCallCodeUnitsThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyCallCodeUnitsThat($predicate)); }
    #[\Override] public function onlyAccessMembersThat(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::onlyAccessMembersThat($predicate)); }

    #[\Override] public function containNumberOfElements(DescribedPredicate $predicate): ClassesShouldConjunction { return $this->append(ArchConditions::containNumberOfClasses($predicate)); }

    #[\Override]
    public function onlyBeAccessed(): OnlyBeAccessedClause
    {
        return new OnlyBeAccessedClauseInternal($this);
    }
}
