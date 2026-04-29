<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMethods;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsShould;
use ArchUnitPhp\Lang\Syntax\Elements\MethodsThat;

/**
 * Concrete `GivenMethods` returned by `ArchRuleDefinition::methods()` (and
 * `codeUnits()` / `constructors()`). The transformer encodes the subject
 * filter; the syntax surface is identical for all three.
 *
 * @internal
 */
final class GivenMethodsInternal implements GivenMethods
{
    /**
     * @param ClassesTransformer<PhpMethod> $transformer
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateConditions = false,
    ) {
    }

    #[\Override]
    public function that(): MethodsThat
    {
        return new MethodsThatInternal(
            $this->transformer,
            $this->priority,
            null,
            'and',
            $this->negateConditions,
        );
    }

    #[\Override]
    public function should(): MethodsShould
    {
        return new MethodsShouldInternal($this->transformer, [], $this->priority, $this->negateConditions);
    }
}
