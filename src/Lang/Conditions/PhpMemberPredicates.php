<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpMember;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpVisibility;

/**
 * Static factories for `DescribedPredicate<PhpMember>`. Members include
 * methods, properties (fields), constants, and enum cases — anything declared
 * inside a class-like body.
 *
 * Mirrors Java's per-file `Has*.Predicates` static-nested factories, applied
 * to `JavaMember`. PHP does not have nested-classes-on-interfaces so we
 * flatten into one facade.
 */
final class PhpMemberPredicates
{
    private function __construct()
    {
    }

    // ------------------------------------------------------------ name predicates

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function name(string $name): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name '%s'", $name),
            static fn (PhpMember $m): bool => $m->getName() === $name,
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function nameMatching(string $regex): DescribedPredicate
    {
        if ($regex === '') {
            throw new \InvalidArgumentException('nameMatching pattern must not be empty');
        }
        return DescribedPredicate::describe(
            sprintf("have name matching '%s'", $regex),
            static fn (PhpMember $m): bool => preg_match($regex, $m->getName()) === 1,
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function nameStartingWith(string $prefix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name starting with '%s'", $prefix),
            static fn (PhpMember $m): bool => str_starts_with($m->getName(), $prefix),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function nameEndingWith(string $suffix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name ending with '%s'", $suffix),
            static fn (PhpMember $m): bool => str_ends_with($m->getName(), $suffix),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function nameContaining(string $infix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name containing '%s'", $infix),
            static fn (PhpMember $m): bool => str_contains($m->getName(), $infix),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function fullName(string $fullName): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have full name '%s'", $fullName),
            static fn (PhpMember $m): bool => $m->getFullName() === $fullName,
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function fullNameMatching(string $regex): DescribedPredicate
    {
        if ($regex === '') {
            throw new \InvalidArgumentException('fullNameMatching pattern must not be empty');
        }
        return DescribedPredicate::describe(
            sprintf("have full name matching '%s'", $regex),
            static fn (PhpMember $m): bool => preg_match($regex, $m->getFullName()) === 1,
        );
    }

    // ------------------------------------------------------------ modifiers / visibility

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function modifier(PhpModifier $modifier): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have modifier '%s'", $modifier->value),
            static fn (PhpMember $m): bool => in_array($modifier, $m->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isStatic(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be static',
            static fn (PhpMember $m): bool => $m->isStatic(),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isFinal(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be final',
            static fn (PhpMember $m): bool => $m->isFinal(),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isAbstract(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be abstract',
            static fn (PhpMember $m): bool => $m->isAbstract(),
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isPublic(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be public',
            static fn (PhpMember $m): bool => $m->getVisibility() === PhpVisibility::PUBLIC,
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isProtected(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be protected',
            static fn (PhpMember $m): bool => $m->getVisibility() === PhpVisibility::PROTECTED,
        );
    }

    /**
     * @return DescribedPredicate<PhpMember>
     */
    public static function isPrivate(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be private',
            static fn (PhpMember $m): bool => $m->getVisibility() === PhpVisibility::PRIVATE,
        );
    }

    // ------------------------------------------------------------ annotations

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     * @return DescribedPredicate<PhpMember>
     */
    public static function annotatedWith(string|DescribedPredicate $attribute): DescribedPredicate
    {
        if ($attribute instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('be annotated with %s', $attribute->getDescription()),
                static function (PhpMember $m) use ($attribute): bool {
                    $registry = $m->getOwner()->_getRegistry();
                    if ($registry === null) {
                        return false;
                    }
                    foreach ($m->getAttributes() as $attr) {
                        $resolved = $registry->tryGet(ltrim($attr->fqcn, '\\'));
                        if ($resolved !== null && $attribute->test($resolved)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($attribute, '\\');
        return DescribedPredicate::describe(
            sprintf("be annotated with '%s'", $fqcn),
            static fn (PhpMember $m): bool => $m->isAnnotatedWith($fqcn),
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     * @return DescribedPredicate<PhpMember>
     */
    public static function metaAnnotatedWith(string|DescribedPredicate $attribute): DescribedPredicate
    {
        if ($attribute instanceof DescribedPredicate) {
            /** @var DescribedPredicate<PhpClassLike> $captured */
            $captured = $attribute;
            return DescribedPredicate::describe(
                sprintf('be meta-annotated with %s', $captured->getDescription()),
                static function (PhpMember $m) use ($captured): bool {
                    $registry = $m->getOwner()->_getRegistry();
                    if ($registry === null) {
                        return false;
                    }
                    $owner = $m->getOwner();
                    $visited = [$owner->getFullName() => true];
                    return PhpClassLikePredicates::walkMetaPredicateForExternal(
                        $m->getAttributes(),
                        $captured,
                        $registry,
                        $visited,
                    );
                },
            );
        }
        $fqcn = ltrim($attribute, '\\');
        return DescribedPredicate::describe(
            sprintf("be meta-annotated with '%s'", $fqcn),
            static fn (PhpMember $m): bool => $m->isMetaAnnotatedWith($fqcn),
        );
    }

    // ------------------------------------------------------------ owner / declaredIn

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpMember>
     */
    public static function declaredIn(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('be declared in %s', $type->getDescription()),
                static fn (PhpMember $m): bool => $type->test($m->getOwner()),
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("be declared in '%s'", $fqcn),
            static fn (PhpMember $m): bool => $m->getOwner()->getFullName() === $fqcn,
        );
    }

    /**
     * Lift a `DescribedPredicate<PhpClassLike>` to a `DescribedPredicate<PhpMember>`
     * that holds when the member's owner satisfies the inner predicate.
     *
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @return DescribedPredicate<PhpMember>
     */
    public static function declaredInClassesThat(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('be declared in classes that %s', $predicate->getDescription()),
            static fn (PhpMember $m): bool => $predicate->test($m->getOwner()),
        );
    }
}
