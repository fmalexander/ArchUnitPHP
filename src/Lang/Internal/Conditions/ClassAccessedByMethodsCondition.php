<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Lang\ArchCondition;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\SimpleConditionEvent;

/**
 * Reverse-arm condition at class scope: "be accessed by methods that
 * <predicate>" / "only be accessed by methods that <predicate>". Unlike
 * `BeAccessedByCondition` (which filters by origin's *class*), this filters
 * by the actual originating method.
 *
 * Class-level edges (extends/implements/use trait/class-level attribute) have
 * no `getOrigin()` method — they're skipped. The skip is intentional: rules
 * like "only methods marked `#[InternalUseOnly]` may call X" don't make
 * sense applied to syntactic links between classes.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class ClassAccessedByMethodsCondition extends ArchCondition
{
    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        private readonly bool $only = false,
    ) {
        parent::__construct(sprintf(
            '%sbe accessed by methods that %s',
            $only ? 'only ' : '',
            $predicate->getDescription(),
        ));
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $matched = 0;
        $considered = 0;

        foreach ($item->getAccessesToSelf() as $access) {
            $origin = $access->getOrigin();
            if ($origin === null) {
                continue;
            }
            $considered++;
            if ($this->predicate->test($origin)) {
                $matched++;
                if (!$this->only) {
                    $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                        'Class <%s> is accessed by Method <%s>',
                        $item->getFullName(),
                        $origin->getFullName(),
                    )));
                }
                continue;
            }
            if ($this->only) {
                $events->add(SimpleConditionEvent::violated($item, sprintf(
                    'Class <%s> is accessed by Method <%s> in %s, which does not %s',
                    $item->getFullName(),
                    $origin->getFullName(),
                    $access->getSourceCodeLocation(),
                    $this->predicate->getDescription(),
                )));
            }
        }

        if (!$this->only && $matched === 0 && $considered > 0) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> is not accessed by any method that %s',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }
}
