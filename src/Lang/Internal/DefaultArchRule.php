<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Lang\AllowEmptyShould;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ArchRuleViolationException;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\CompositeArchRule;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Priority;

/**
 * Concrete `ArchRule` produced by the DSL syntax-builder layer when a user
 * reaches a terminal `should()` clause. Holds a transformer, a condition, and
 * presentation metadata. Mirrors Java's `lang/syntax/ObjectsShouldInternal`
 * (which has no PHP analogue split because we don't need package-private).
 *
 * @template T
 */
final class DefaultArchRule implements ArchRule
{
    /**
     * @param ClassesTransformer<T> $transformer
     * @param ArchCondition<T> $condition
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly ArchCondition $condition,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly ?string $descriptionOverride = null,
        private readonly ?string $because = null,
        private readonly ?AllowEmptyShould $allowEmptyShould = null,
    ) {
    }

    #[\Override]
    public function check(PhpClasses $classes): void
    {
        $result = $this->evaluate($classes);
        if ($result->hasViolation()) {
            throw new ArchRuleViolationException($result->getFailureReport());
        }
    }

    #[\Override]
    public function evaluate(PhpClasses $classes): EvaluationResult
    {
        $items = $this->transformer->transform($classes);
        $list = iterator_to_array($items, false);

        $events = new ConditionEvents();
        $this->condition->init($list);
        foreach ($list as $item) {
            $this->condition->check($item, $events);
        }
        $this->condition->finish($events);

        $allowEmpty = $this->allowEmptyShould ?? \ArchUnitPhp\Lang\ArchConfiguration::get()->failOnEmptyShouldAllowance();
        $inputWasEmpty = $list === [] && !$this->condition->acceptsEmptyInput();

        return new EvaluationResult(
            $this->getDescription(),
            $this->priority,
            $events,
            $allowEmpty,
            $inputWasEmpty,
        );
    }

    #[\Override]
    public function because(string $reason): ArchRule
    {
        return new self(
            $this->transformer,
            $this->condition,
            $this->priority,
            $this->descriptionOverride,
            $this->because === null ? $reason : $this->because . ', ' . $reason,
            $this->allowEmptyShould,
        );
    }

    #[\Override]
    public function as(string $description, string|int|float ...$args): ArchRule
    {
        return new self(
            $this->transformer,
            $this->condition,
            $this->priority,
            $args === [] ? $description : sprintf($description, ...$args),
            $this->because,
            $this->allowEmptyShould,
        );
    }

    #[\Override]
    public function allowEmptyShould(bool $allowEmptyShould): ArchRule
    {
        return new self(
            $this->transformer,
            $this->condition,
            $this->priority,
            $this->descriptionOverride,
            $this->because,
            AllowEmptyShould::fromBoolean($allowEmptyShould),
        );
    }

    #[\Override]
    public function and(ArchRule $other): ArchRule
    {
        return CompositeArchRule::of($this)->and($other);
    }

    #[\Override]
    public function getDescription(): string
    {
        if ($this->descriptionOverride !== null) {
            return $this->because === null
                ? $this->descriptionOverride
                : sprintf('%s, because %s', $this->descriptionOverride, $this->because);
        }
        $description = sprintf('%s should %s', $this->transformer->getDescription(), $this->condition->getDescription());
        if ($this->because !== null) {
            $description .= sprintf(', because %s', $this->because);
        }
        return $description;
    }
}
