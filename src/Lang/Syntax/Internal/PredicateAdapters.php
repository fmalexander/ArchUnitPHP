<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Internal;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpMethod;
use ArchUnitPhp\Core\Domain\PhpProperty;

/**
 * Adapt subject-typed predicates so the same `PhpMemberPredicates` factories
 * can feed `MethodsThatInternal` and `FieldsThatInternal` despite invariant
 * `DescribedPredicate<T>` template binding.
 *
 * The runtime behavior is identical (the inner predicate tests on a
 * `PhpMember`, and `PhpMethod`/`PhpProperty` IS-A `PhpMember`); the wrapper
 * exists purely to satisfy static analysis.
 *
 * @internal
 */
final class PredicateAdapters
{
    private function __construct()
    {
    }

    /**
     * @param DescribedPredicate<PhpMember> $memberPredicate
     * @return DescribedPredicate<PhpMethod>
     */
    public static function memberPredicateAsMethodPredicate(DescribedPredicate $memberPredicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            $memberPredicate->getDescription(),
            static fn (PhpMethod $m): bool => $memberPredicate->test($m),
        );
    }

    /**
     * @param DescribedPredicate<PhpMember> $memberPredicate
     * @return DescribedPredicate<PhpProperty>
     */
    public static function memberPredicateAsPropertyPredicate(DescribedPredicate $memberPredicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            $memberPredicate->getDescription(),
            static fn (PhpProperty $p): bool => $memberPredicate->test($p),
        );
    }
}
