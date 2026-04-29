<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsShould;
use ArchUnitPhp\Lang\Syntax\Elements\FieldsThat;
use ArchUnitPhp\Lang\Syntax\Elements\GivenFields;

/**
 * Concrete `GivenFields` returned by `ArchRuleDefinition::fields()` /
 * `properties()` / `noFields()` / `noProperties()`.
 *
 * @internal
 */
final class GivenFieldsInternal implements GivenFields
{
    /**
     * @param ClassesTransformer<PhpProperty> $transformer
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateConditions = false,
    ) {
    }

    #[\Override]
    public function that(): FieldsThat
    {
        return new FieldsThatInternal(
            $this->transformer,
            $this->priority,
            null,
            'and',
            $this->negateConditions,
        );
    }

    #[\Override]
    public function should(): FieldsShould
    {
        return new FieldsShouldInternal($this->transformer, [], $this->priority, $this->negateConditions);
    }
}
