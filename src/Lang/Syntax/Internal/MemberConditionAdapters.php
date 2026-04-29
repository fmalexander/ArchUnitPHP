<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;

/**
 * Adapt subject-typed conditions so a single member-level
 * `ArchCondition<PhpMember>` instance can drive method/field/codeUnit/
 * constructor subjects despite invariant `ArchCondition<T>` template binding.
 *
 * Wraps inner condition lifecycle (`init`/`check`/`finish`) preserving the
 * underlying behavior; types are lifted purely for static analysis.
 *
 * @internal
 */
final class MemberConditionAdapters
{
    private function __construct()
    {
    }

    /**
     * @param ArchCondition<PhpMember> $inner
     * @return ArchCondition<PhpMethod>
     */
    public static function asMethodCondition(ArchCondition $inner): ArchCondition
    {
        return new MethodConditionAdapter($inner);
    }

    /**
     * @param ArchCondition<PhpMember> $inner
     * @return ArchCondition<PhpProperty>
     */
    public static function asPropertyCondition(ArchCondition $inner): ArchCondition
    {
        return new PropertyConditionAdapter($inner);
    }
}

/**
 * @internal
 * @extends ArchCondition<PhpMethod>
 */
final class MethodConditionAdapter extends ArchCondition
{
    /**
     * @param ArchCondition<PhpMember> $inner
     */
    public function __construct(
        private readonly ArchCondition $inner,
    ) {
        parent::__construct($inner->getDescription());
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $this->inner->init($allObjectsToTest);
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $this->inner->check($item, $events);
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        $this->inner->finish($events);
    }
}

/**
 * @internal
 * @extends ArchCondition<PhpProperty>
 */
final class PropertyConditionAdapter extends ArchCondition
{
    /**
     * @param ArchCondition<PhpMember> $inner
     */
    public function __construct(
        private readonly ArchCondition $inner,
    ) {
        parent::__construct($inner->getDescription());
    }

    #[\Override]
    public function init(iterable $allObjectsToTest): void
    {
        $this->inner->init($allObjectsToTest);
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $this->inner->check($item, $events);
    }

    #[\Override]
    public function finish(ConditionEvents $events): void
    {
        $this->inner->finish($events);
    }
}
