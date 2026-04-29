<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "be accessed by methods that <predicate>" — `PhpAccess::getOrigin()` is the
 * caller method. Class-level edges (extends/implements/trait-use/class-level
 * attribute) have a null origin and are skipped.
 *
 * @extends ArchCondition<PhpMember>
 */
final class MemberAccessedByMethodsCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
    ) {
        parent::__construct(sprintf(
            'be accessed by methods that %s',
            $predicate->getDescription(),
        ));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $matched = 0;
        foreach ($item->getAccessesToSelf() as $access) {
            $origin = $access->getOrigin();
            if ($origin === null) {
                continue;
            }
            if ($this->predicate->test($origin)) {
                $matched++;
                $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                    'Member <%s> is accessed by method <%s>',
                    $item->getFullName(),
                    $origin->getFullName(),
                )));
            }
        }
        if ($matched === 0) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Member <%s> is not accessed by any method that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
