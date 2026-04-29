<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Base\HasDescription;
use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * The contract every architecture rule satisfies. Mirrors `lang/ArchRule.java`.
 *
 * Construction goes via `ArchRuleDefinition::classes()->...` (and friends);
 * users rarely instantiate concrete `ArchRule`s directly. Once built, rules
 * are immutable and reusable across `check()` calls.
 *
 * Rules carry a description ("classes that reside in 'foo' should be public")
 * derived from the predicates and conditions that built them. `because()` and
 * `as()` let callers customize the message without changing semantics.
 */
interface ArchRule extends CanBeEvaluated, HasDescription
{
    /**
     * Run the rule. Throws `ArchRuleViolationException` when the produced
     * `EvaluationResult::hasViolation()` is true.
     */
    public function check(PhpClasses $classes): void;

    #[\Override]
    public function evaluate(PhpClasses $classes): EvaluationResult;

    /**
     * Append a rationale phrase to the rule description: "<description>,
     * because <reason>". Doesn't change evaluation.
     */
    public function because(string $reason): self;

    /**
     * Replace the rule description verbatim. `sprintf` semantics when args
     * are passed.
     */
    public function as(string $description, string|int|float ...$args): self;

    /**
     * Override `archRule.failOnEmptyShould` for this specific rule.
     */
    public function allowEmptyShould(bool $allowEmptyShould): self;

    /**
     * Conjoin two rules — the resulting rule passes only when both pass and
     * its failure report aggregates both. Equivalent to
     * `CompositeArchRule::of($this)->and($other)`.
     */
    public function and(self $other): self;
}
