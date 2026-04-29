<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpProperty;

/**
 * Static factories for `DescribedPredicate<PhpProperty>`. PHP equivalent of
 * Java's `JavaField.Predicates`. Includes PHP-specific predicates for
 * promoted constructor properties, readonly, and PHP 8.4 property hooks.
 */
final class PhpPropertyPredicates
{
    private function __construct()
    {
    }

    // ------------------------------------------------------------ raw type

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpProperty>
     */
    public static function rawType(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('have raw type %s', $type->getDescription()),
                static function (PhpProperty $p) use ($type): bool {
                    $registry = $p->getOwner()->_getRegistry();
                    if ($registry === null) {
                        return false;
                    }
                    foreach ($p->getType()->getErasure() as $fqcn) {
                        $resolved = $registry->tryGet(ltrim($fqcn, '\\'));
                        if ($resolved !== null && $type->test($resolved)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("have raw type '%s'", $fqcn),
            static fn (PhpProperty $p): bool => in_array($fqcn, $p->getType()->getErasure(), true),
        );
    }

    // ------------------------------------------------------------ PHP-specific

    /**
     * @return DescribedPredicate<PhpProperty>
     */
    public static function isReadonly(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be readonly',
            static fn (PhpProperty $p): bool => $p->isReadonly(),
        );
    }

    /**
     * @return DescribedPredicate<PhpProperty>
     */
    public static function isPromoted(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be promoted',
            static fn (PhpProperty $p): bool => $p->isPromoted(),
        );
    }

    /**
     * @return DescribedPredicate<PhpProperty>
     */
    public static function isHooked(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be hooked',
            static fn (PhpProperty $p): bool => $p->getHooks() !== [],
        );
    }

    /**
     * @return DescribedPredicate<PhpProperty>
     */
    public static function hasReadHook(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'have a read hook',
            static fn (PhpProperty $p): bool => $p->getReadHook() !== null,
        );
    }

    /**
     * @return DescribedPredicate<PhpProperty>
     */
    public static function hasWriteHook(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'have a write hook',
            static fn (PhpProperty $p): bool => $p->getWriteHook() !== null,
        );
    }
}
