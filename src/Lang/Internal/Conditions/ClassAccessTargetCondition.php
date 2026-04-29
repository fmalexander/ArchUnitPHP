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
 * Class-level condition over a filtered slice of `getAccessesFromSelf()`.
 * Generalizes the call/field/code-unit "where" and "only" conditions from
 * `lang/conditions/ArchConditions.java`:
 *
 * - `accessFieldsWhere(predicate)`        : kinds = property/field-write reads,   any-mode
 * - `getFieldsWhere(predicate)`           : kinds = property/field-write *reads*, any-mode
 * - `setFieldsWhere(predicate)`           : kinds = property/field-write *writes*, any-mode
 * - `callMethodWhere(predicate)`          : kinds = method-call/method-ref/static, any-mode
 * - `callConstructorWhere(predicate)`     : kinds = instantiation,                 any-mode
 * - `callCodeUnitWhere(predicate)`        : kinds = call + instantiation,          any-mode
 * - `accessTargetWhere(predicate)`        : kinds = all dynamic accesses,          any-mode
 *
 * In `any` mode (default), at least one matching access satisfies; if none
 * matches, a single violation is emitted. In `only` mode, every access in the
 * filtered slice must match the predicate; non-matching accesses are violations.
 *
 * @extends ArchCondition<PhpClassLike>
 */
final class ClassAccessTargetCondition extends ArchCondition
{
    /** @var array<string, true>|null indexed by PhpAccessKind->value; null means "all dynamic accesses" */
    private readonly ?array $kindSet;

    /**
     * @param DescribedPredicate<PhpAccess> $predicate
     * @param list<PhpAccessKind>|null $kindFilter null means "all dynamic accesses"
     */
    public function __construct(
        private readonly DescribedPredicate $predicate,
        ?array $kindFilter,
        private readonly bool $only,
        string $verbDescription,
    ) {
        if ($kindFilter === null) {
            $this->kindSet = null;
        } else {
            $set = [];
            foreach ($kindFilter as $kind) {
                $set[$kind->value] = true;
            }
            $this->kindSet = $set;
        }
        parent::__construct(self::composeDescription($verbDescription, $predicate));
    }

    /**
     * @param DescribedPredicate<PhpAccess> $predicate
     */
    private static function composeDescription(string $verb, DescribedPredicate $predicate): string
    {
        if ($verb === '') {
            return $predicate->getDescription();
        }
        return sprintf('%s %s', $verb, $predicate->getDescription());
    }

    #[\Override]
    public function check(mixed $item, ConditionEvents $events): void
    {
        $accesses = $this->filteredAccesses($item);

        $matched = 0;
        foreach ($accesses as $access) {
            if ($this->predicate->test($access)) {
                $matched++;
                if (!$this->only) {
                    $events->add(SimpleConditionEvent::satisfied($item, sprintf(
                        '%s in %s satisfies "%s"',
                        $access->getDescription(),
                        $access->getSourceCodeLocation(),
                        $this->predicate->getDescription(),
                    )));
                }
                continue;
            }
            if ($this->only) {
                $events->add(SimpleConditionEvent::violated($item, sprintf(
                    '%s in %s does not %s',
                    $access->getDescription(),
                    $access->getSourceCodeLocation(),
                    $this->predicate->getDescription(),
                )));
            }
        }

        if (!$this->only && $matched === 0) {
            $events->add(SimpleConditionEvent::violated($item, sprintf(
                'Class <%s> has no access matching "%s"',
                $item->getFullName(),
                $this->predicate->getDescription(),
            )));
        }
    }

    /**
     * @return list<PhpAccess>
     */
    private function filteredAccesses(PhpClassLike $item): array
    {
        $all = $item->getAccessesFromSelf();
        if ($this->kindSet === null) {
            return $all;
        }
        $set = $this->kindSet;
        return array_values(array_filter(
            $all,
            static fn (PhpAccess $a): bool => isset($set[$a->getKind()->value]),
        ));
    }
}
