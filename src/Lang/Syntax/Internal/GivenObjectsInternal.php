<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Conditions\ArchConditions;
use ArchUnitPhp\Lang\Internal\DefaultArchRule;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenConjunction;
use ArchUnitPhp\Lang\Syntax\Elements\GivenObjects;

/**
 * Subject-agnostic builder root used by `ArchRuleDefinition::all()` and
 * `ArchRuleDefinition::no()`. Mirrors Java's
 * `lang/syntax/elements/GivenObjects` + `GivenObjectsConjunction`.
 *
 * Lets advanced users reach for the rule engine directly with a custom
 * `ClassesTransformer<T>` and raw `DescribedPredicate<T>` / `ArchCondition<T>`.
 * The typed subject builders (`GivenClasses` / `GivenMethods` / …) cover the
 * 95% case; this is the escape hatch.
 *
 * Holds an accumulated predicate (defaults to `alwaysTrue`) and a flag
 * tracking whether `no()` was used (which negates the should-clause condition).
 *
 * @internal
 * @template T
 * @implements GivenObjects<T>
 * @implements GivenConjunction<T>
 */
final class GivenObjectsInternal implements GivenObjects, GivenConjunction
{
    /** @var DescribedPredicate<T> */
    private readonly DescribedPredicate $predicate;

    /**
     * @param ClassesTransformer<T> $transformer
     * @param DescribedPredicate<T>|null $predicate when null, defaults to `alwaysTrue` (no filtering)
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateConditions = false,
        ?DescribedPredicate $predicate = null,
    ) {
        /** @var DescribedPredicate<T> $effective */
        $effective = $predicate ?? DescribedPredicate::alwaysTrue();
        $this->predicate = $effective;
    }

    #[\Override]
    public function that(DescribedPredicate $predicate): GivenConjunction
    {
        return new self(
            $this->transformer,
            $this->priority,
            $this->negateConditions,
            $predicate,
        );
    }

    #[\Override]
    public function and(DescribedPredicate $predicate): GivenConjunction
    {
        return new self(
            $this->transformer,
            $this->priority,
            $this->negateConditions,
            $this->predicate->and($predicate),
        );
    }

    #[\Override]
    public function or(DescribedPredicate $predicate): GivenConjunction
    {
        return new self(
            $this->transformer,
            $this->priority,
            $this->negateConditions,
            $this->predicate->or($predicate),
        );
    }

    #[\Override]
    public function should(ArchCondition $condition): ArchRule
    {
        /** @var ArchCondition<T> $effective */
        $effective = $this->negateConditions ? ArchConditions::never($condition) : $condition;
        /** @var \ArchUnitPhp\Lang\ClassesTransformer<T> $transformer */
        $transformer = $this->transformer->that($this->predicate);
        return new DefaultArchRule($transformer, $effective, $this->priority);
    }
}
