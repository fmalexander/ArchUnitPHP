<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Lang\ClassesTransformer;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\Syntax\Elements\GivenMembers;
use ArchUnitPhp\Lang\Syntax\Elements\MembersShould;
use ArchUnitPhp\Lang\Syntax\Elements\MembersThat;

/**
 * Concrete `GivenMembers` returned by `ArchRuleDefinition::members()`.
 *
 * @internal
 */
final class GivenMembersInternal implements GivenMembers
{
    /**
     * @param ClassesTransformer<PhpMember> $transformer
     */
    public function __construct(
        private readonly ClassesTransformer $transformer,
        private readonly Priority $priority = Priority::MEDIUM,
        private readonly bool $negateConditions = false,
    ) {
    }

    #[\Override]
    public function that(): MembersThat
    {
        return new MembersThatInternal(
            $this->transformer,
            $this->priority,
            null,
            'and',
            $this->negateConditions,
        );
    }

    #[\Override]
    public function should(): MembersShould
    {
        return new MembersShouldInternal($this->transformer, [], $this->priority, $this->negateConditions);
    }
}
