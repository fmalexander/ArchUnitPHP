<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * "access classes that <predicate>" — at least one method-call /
 * property-access / instantiation / etc. from this class must land on a class
 * matching the predicate. Distinct from `dependOn` because it scopes to
 * dynamic-call-shaped accesses (excludes pure type references in signatures).
 *
 * Mirrors `lang/conditions/ClassAccessesCondition.java`.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class ClassAccessesCondition extends ArchCondition
{
    private const ACCESS_KINDS = [
        PhpAccessKind::METHOD_CALL,
        PhpAccessKind::METHOD_REFERENCE,
        PhpAccessKind::INSTANTIATION,
        PhpAccessKind::PROPERTY_READ,
        PhpAccessKind::PROPERTY_WRITE,
        PhpAccessKind::STATIC_PROPERTY_READ,
        PhpAccessKind::STATIC_PROPERTY_WRITE,
        PhpAccessKind::CONSTANT_ACCESS,
    ];

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @param bool $only when true, every access must match (else any-match suffices)
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        private readonly bool $only = false,
    ) {
        parent::__construct(sprintf(
            '%saccess classes that %s',
            $only ? 'only ' : '',
            $predicate->getDescription(),
        ));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $accesses = array_values(array_filter(
            $item->getAccessesFromSelf(),
            static fn (PhpAccess $a): bool => in_array($a->getKind(), self::ACCESS_KINDS, true),
        ));

        $matched = 0;
        foreach ($accesses as $access) {
            $owner = $access->getTargetOwner();
            if ($owner !== null && $this->predicate->test($owner)) {
                $matched++;
                if (!$this->only) {
                    $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                        'Class <%s> accesses <%s>',
                        $item->getFullName(),
                        $owner->getFullName(),
                    )));
                }
                continue;
            }
            if ($this->only) {
                $events->add(SimpleConditionEvent::violated($item, sprintf(
                    'Class <%s> accesses <%s> in %s, which does not %s',
                    $item->getFullName(),
                    $owner !== null ? $owner->getFullName() : $access->getTarget()->getFullName(),
                    $access->getSourceCodeLocation(),
                    $this->predicate->getDescription(),
                )));
            }
        }
        if (!$this->only && $matched === 0) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> does not access any class that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
