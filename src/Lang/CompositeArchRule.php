<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * Conjoins multiple `ArchRule`s into one. The composite passes only when every
 * member rule passes; failure reports concatenate. Mirrors
 * `lang/CompositeArchRule.java`.
 */
final class CompositeArchRule implements ArchRule
{
    /**
     * @param non-empty-list<ArchRule> $rules
     */
    private function __construct(
        private readonly array $rules,
        private readonly ?string $descriptionOverride = null,
        private readonly ?string $because = null,
        private readonly ?AllowEmptyShould $allowEmptyShould = null,
    ) {
    }

    public static function of(ArchRule $rule): self
    {
        return new self([$rule]);
    }

    #[\Override]
    public function and(ArchRule $other): self
    {
        return new self([...$this->rules, $other], $this->descriptionOverride, $this->because, $this->allowEmptyShould);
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
        $merged = new ConditionEvents();
        $allEmpty = true;
        foreach ($this->rules as $rule) {
            $rule = $this->allowEmptyShould === null ? $rule : $rule->allowEmptyShould($this->allowEmptyShould->isAllowed());
            $r = $rule->evaluate($classes);
            foreach ($r->events->getEvents() as $event) {
                $merged->add($event);
            }
            if (!$r->inputWasEmpty) {
                $allEmpty = false;
            }
        }
        $allowEmpty = $this->allowEmptyShould ?? ArchConfiguration::get()->failOnEmptyShouldAllowance();
        return new EvaluationResult(
            $this->getDescription(),
            Priority::MEDIUM,
            $merged,
            $allowEmpty,
            $allEmpty,
        );
    }

    #[\Override]
    public function because(string $reason): ArchRule
    {
        return new self($this->rules, $this->descriptionOverride, $this->because === null ? $reason : $this->because . ', ' . $reason, $this->allowEmptyShould);
    }

    #[\Override]
    public function as(string $description, string|int|float ...$args): ArchRule
    {
        return new self($this->rules, $args === [] ? $description : sprintf($description, ...$args), $this->because, $this->allowEmptyShould);
    }

    #[\Override]
    public function allowEmptyShould(bool $allowEmptyShould): ArchRule
    {
        return new self($this->rules, $this->descriptionOverride, $this->because, AllowEmptyShould::fromBoolean($allowEmptyShould));
    }

    #[\Override]
    public function getDescription(): string
    {
        if ($this->descriptionOverride !== null) {
            $base = $this->descriptionOverride;
        } else {
            $base = implode(' and ', array_map(static fn (ArchRule $r): string => $r->getDescription(), $this->rules));
        }
        return $this->because === null ? $base : sprintf('%s, because %s', $base, $this->because);
    }
}
