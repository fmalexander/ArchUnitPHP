<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "be accessed by classes that <predicate>" — at least one access (or every
 * access in `only` mode) reaching the member must originate from a class
 * matching the predicate. Walks `PhpMember::getAccessesToSelf()`.
 *
 * Mirrors Java's `MemberAccessedByPredicateCondition` family at member scope.
 *
 * @extends ArchCondition<PhpMember>
 */
final class MemberAccessedByClassesCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @param bool $only when true, every access must match (else any-match suffices)
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        private readonly bool $only = false,
    ) {
        parent::__construct(sprintf(
            '%sbe accessed by classes that %s',
            $only ? 'only ' : '',
            $predicate->getDescription(),
        ));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $matched = 0;
        $accesses = $item->getAccessesToSelf();

        foreach ($accesses as $access) {
            $originOwner = $access->getOriginOwner();
            if ($this->predicate->test($originOwner)) {
                $matched++;
                if (!$this->only) {
                    $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                        'Member <%s> is accessed by <%s>',
                        $item->getFullName(),
                        $originOwner->getFullName(),
                    )));
                }
                continue;
            }
            if ($this->only) {
                $events->add(SimpleConditionEvent::violated($item, sprintf(
                    'Member <%s> is accessed by <%s> in %s, which does not %s',
                    $item->getFullName(),
                    $originOwner->getFullName(),
                    $access->getSourceCodeLocation(),
                    $this->predicate->getDescription(),
                )));
            }
        }
        if (!$this->only && $matched === 0) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Member <%s> is not accessed by any class that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
