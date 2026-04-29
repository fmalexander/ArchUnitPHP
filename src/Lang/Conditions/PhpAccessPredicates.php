<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\Access\PhpAccess;
use ArchUnitPhp\Core\Domain\Access\PhpAccessKind;
use ArchUnitPhp\Core\Domain\Access\Target\PhpAccessTarget;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMethod;

/**
 * Static factories for `DescribedPredicate<PhpAccess>` instances. The DSL's
 * low-level `accessTargetWhere(...)`/`getFieldsWhere(...)`/`callMethodWhere(...)`
 * surfaces consume these. Mirrors Java's `JavaAccess.Predicates` /
 * `JavaAccessPackagePredicate` static-nested classes, flattened into one PHP
 * facade.
 *
 * Higher-level patterns (e.g. "the target's owner resides in namespace X") can
 * be expressed by combining these with `PhpClassLikePredicates`.
 */
final class PhpAccessPredicates
{
    private function __construct()
    {
    }

    /**
     * @param DescribedPredicate<PhpAccessTarget> $predicate
     * @return DescribedPredicate<PhpAccess>
     */
    public static function target(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('target %s', $predicate->getDescription()),
            static fn (PhpAccess $access): bool => $predicate->test($access->getTarget()),
        );
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return DescribedPredicate<PhpAccess>
     */
    public static function targetOwner(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('target owner %s', $predicate->getDescription()),
            static function (PhpAccess $access) use ($predicate): bool {
                $owner = $access->getTargetOwner();
                return $owner !== null && $predicate->test($owner);
            },
        );
    }

    /**
     * @param DescribedPredicate<PhpMethod> $predicate
     * @return DescribedPredicate<PhpAccess>
     */
    public static function origin(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('origin %s', $predicate->getDescription()),
            static function (PhpAccess $access) use ($predicate): bool {
                $origin = $access->getOrigin();
                return $origin !== null && $predicate->test($origin);
            },
        );
    }

    /**
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return DescribedPredicate<PhpAccess>
     */
    public static function originOwner(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('origin owner %s', $predicate->getDescription()),
            static fn (PhpAccess $access): bool => $predicate->test($access->getOriginOwner()),
        );
    }

    /**
     * @return DescribedPredicate<PhpAccess>
     */
    public static function accessKind(PhpAccessKind $kind): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('access kind %s', $kind->value),
            static fn (PhpAccess $access): bool => $access->getKind() === $kind,
        );
    }

    /**
     * "the target's owner resides in namespace `<identifier>`" — convenience
     * over `targetOwner(PhpClassLikePredicates::resideInNamespace(...))`.
     *
     * @return DescribedPredicate<PhpAccess>
     */
    public static function targetOwnerResidingInNamespace(string $identifier): DescribedPredicate
    {
        return self::targetOwner(PhpClassLikePredicates::resideInNamespace($identifier))
            ->as("target owner resides in namespace '%s'", $identifier);
    }

    /**
     * @return DescribedPredicate<PhpAccess>
     */
    public static function targetOwnerResidingInAnyNamespace(string ...$identifiers): DescribedPredicate
    {
        $list = "['" . implode("', '", $identifiers) . "']";
        return self::targetOwner(PhpClassLikePredicates::resideInAnyNamespace(...$identifiers))
            ->as("target owner resides in any namespace %s", $list);
    }

    /**
     * @return DescribedPredicate<PhpAccess>
     */
    public static function originOwnerResidingInNamespace(string $identifier): DescribedPredicate
    {
        return self::originOwner(PhpClassLikePredicates::resideInNamespace($identifier))
            ->as("origin owner resides in namespace '%s'", $identifier);
    }
}
