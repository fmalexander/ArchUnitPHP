<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesShould;
use ArchUnitPhp\Lang\Syntax\Elements\ClassesThat;
use ArchUnitPhp\Lang\Syntax\Elements\GivenClasses;

/**
 * Concrete `GivenClasses` returned by `ArchRuleDefinition::classes()`. Holds
 * the input transformer and dispatches into `ClassesThat` / `ClassesShould`.
 *
 * The "no" variant (from `ArchRuleDefinition::noClasses()`) constructs the
 * same thing with `negateConditions: true` so every condition emerging from
 * `should()` is wrapped in `NeverCondition` before evaluation.
 *
 * @internal
 */
final class GivenClassesInternal implements GivenClasses
{
    /**
     * @param ClassesTransformer<PhpClassLike> $transformer
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateConditions = false,
    ) {
    }

    #[\Override]
    public function that(): ClassesThat
    {
        return new ClassesThatInternal(
            $this->transformer,
            $this->priority,
            null,
            'and',
            $this->negateConditions,
        );
    }

    #[\Override]
    public function should(): ClassesShould
    {
        return new ClassesShouldInternal($this->transformer, [], $this->priority, $this->negateConditions);
    }
}
