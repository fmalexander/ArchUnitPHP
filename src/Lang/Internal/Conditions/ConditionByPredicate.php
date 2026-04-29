<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * Adapter: lift a `DescribedPredicate<T>` into an `ArchCondition<T>`. The
 * condition emits a satisfied event when the predicate holds and a violation
 * (with the predicate's description as the message) when it doesn't.
 *
 * The verb is interpolated into the description (`'be public'` →
 * "Foo should be public"); call sites pass `verbDescription` already
 * formatted ("be public", "have name matching 'Foo*'").
 *
 * Mirrors Java's `ArchCondition.from(DescribedPredicate)` factory.
 *
 * @template T of object
 * @extends ArchCondition<T>
 */
final class ConditionByPredicate extends ArchCondition
{
    /**
     * @param DescribedPredicate<T> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        string $verbDescription,
    ) {
        parent::__construct($verbDescription);
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        if ($this->predicate->test($item)) {
            $events->add(SimpleConditionEvent::satisfied($item, self::describeItem($item) . ' satisfies ' . $this->predicate->getDescription()));
            return;
        }
        $events->add(SimpleConditionEvent::violated($item, self::describeItem($item) . ' does not ' . $this->getDescription()));
    }

    private static function describeItem(mixed $item): string
    {
        if ($item instanceof \ArchUnitPhp\Core\Domain\PhpClassLike) {
            return 'Class <' . $item->getFullName() . '>';
        }
        if ($item instanceof \ArchUnitPhp\Core\Domain\PhpMember) {
            return 'Member <' . $item->getFullName() . '>';
        }
        return '<item>';
    }
}
