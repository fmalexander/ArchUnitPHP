<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * Reverse-arm condition: "be accessed by classes that <predicate>" / "only be
 * accessed by classes that <predicate>" — uses `getAccessesToSelf()` (and the
 * implied origin owner) to evaluate which classes touch this one.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class BeAccessedByCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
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
        $accesses = $item->getAccessesToSelf();
        $matched = 0;
        foreach ($accesses as $access) {
            $origin = $access->getOriginOwner();
            if ($this->predicate->test($origin)) {
                $matched++;
                if (!$this->only) {
                    $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                        'Class <%s> is accessed by <%s>',
                        $item->getFullName(),
                        $origin->getFullName(),
                    )));
                }
                continue;
            }
            if ($this->only) {
                $events->add(SimpleConditionEvent::violated($item, sprintf(
                    'Class <%s> is accessed by <%s> in %s, which does not %s',
                    $item->getFullName(),
                    $origin->getFullName(),
                    $access->getSourceCodeLocation(),
                    $this->predicate->getDescription(),
                )));
            }
        }
        if (!$this->only && $matched === 0 && $accesses !== []) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> is not accessed by any class that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
