<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Conditions;

use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Core\Domain\PhpClass;
use ArchUnitPhp\Core\Domain\PhpClassLike;
use ArchUnitPhp\Core\Domain\PhpEnum;
use ArchUnitPhp\Core\Domain\PhpInterface;
use ArchUnitPhp\Core\Domain\PhpModifier;
use ArchUnitPhp\Core\Domain\PhpNamespace;
use ArchUnitPhp\Core\Domain\PhpTrait;

/**
 * Static factories that produce `DescribedPredicate<PhpClassLike>` instances
 * for every class-level discriminator the DSL exposes. Mirrors Java's per-file
 * `Has*.Predicates` and `JavaClass.Predicates` static-nested classes, flattened
 * into one PHP facade because we don't have nested-classes-on-interfaces.
 *
 * Internal builders (`ClassesThatInternal`, `ClassesShouldInternal`) consume
 * these to materialize the user-facing fluent surface.
 */
final class PhpClassLikePredicates
{
    private function __construct()
    {
    }

    // ------------------------------------------------------------ name predicates (HasName)

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function name(string $name): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name '%s'", $name),
            static fn (PhpClassLike $c): bool => $c->getName() === $name,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function nameMatching(string $regex): DescribedPredicate
    {
        if ($regex === '') {
            throw new \InvalidArgumentException('nameMatching pattern must not be empty');
        }
        return DescribedPredicate::describe(
            sprintf("have name matching '%s'", $regex),
            static fn (PhpClassLike $c): bool => preg_match($regex, $c->getName()) === 1,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function nameStartingWith(string $prefix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name starting with '%s'", $prefix),
            static fn (PhpClassLike $c): bool => str_starts_with($c->getName(), $prefix),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function nameEndingWith(string $suffix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name ending with '%s'", $suffix),
            static fn (PhpClassLike $c): bool => str_ends_with($c->getName(), $suffix),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function nameContaining(string $infix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have name containing '%s'", $infix),
            static fn (PhpClassLike $c): bool => str_contains($c->getName(), $infix),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function fullName(string $fqcn): DescribedPredicate
    {
        $fqcn = ltrim($fqcn, '\\');
        return DescribedPredicate::describe(
            sprintf("have fully qualified name '%s'", $fqcn),
            static fn (PhpClassLike $c): bool => $c->getFullName() === $fqcn,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function fullNameMatching(string $regex): DescribedPredicate
    {
        if ($regex === '') {
            throw new \InvalidArgumentException('fullNameMatching pattern must not be empty');
        }
        return DescribedPredicate::describe(
            sprintf("have fully qualified name matching '%s'", $regex),
            static fn (PhpClassLike $c): bool => preg_match($regex, $c->getFullName()) === 1,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function simpleName(string $name): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have simple name '%s'", $name),
            static fn (PhpClassLike $c): bool => $c->getSimpleName() === $name,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function simpleNameStartingWith(string $prefix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have simple name starting with '%s'", $prefix),
            static fn (PhpClassLike $c): bool => str_starts_with($c->getSimpleName(), $prefix),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function simpleNameEndingWith(string $suffix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have simple name ending with '%s'", $suffix),
            static fn (PhpClassLike $c): bool => str_ends_with($c->getSimpleName(), $suffix),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function simpleNameContaining(string $infix): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have simple name containing '%s'", $infix),
            static fn (PhpClassLike $c): bool => str_contains($c->getSimpleName(), $infix),
        );
    }

    // ------------------------------------------------------------ namespace

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function resideInNamespace(string $identifier): DescribedPredicate
    {
        $tokens = self::tokenizeIdentifier($identifier);
        return DescribedPredicate::describe(
            sprintf("reside in namespace '%s'", $identifier),
            static function (PhpClassLike $c) use ($tokens): bool {
                $namespace = $c->getNamespace()->getName();
                $segments = $namespace === '' ? [] : explode('\\', $namespace);
                return self::matchTokens($tokens, $segments, 0, 0);
            },
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function resideInAnyNamespace(string ...$identifiers): DescribedPredicate
    {
        $tokensList = [];
        foreach ($identifiers as $identifier) {
            $tokensList[] = self::tokenizeIdentifier($identifier);
        }
        $list = "['" . implode("', '", $identifiers) . "']";
        return DescribedPredicate::describe(
            sprintf("reside in any namespace %s", $list),
            static function (PhpClassLike $c) use ($tokensList): bool {
                $namespace = $c->getNamespace()->getName();
                $segments = $namespace === '' ? [] : explode('\\', $namespace);
                foreach ($tokensList as $tokens) {
                    if (self::matchTokens($tokens, $segments, 0, 0)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function resideOutsideOfNamespace(string $identifier): DescribedPredicate
    {
        return self::resideInNamespace($identifier)->negate()->as("reside outside of namespace '%s'", $identifier);
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function resideOutsideOfNamespaces(string ...$identifiers): DescribedPredicate
    {
        $list = "['" . implode("', '", $identifiers) . "']";
        return self::resideInAnyNamespace(...$identifiers)->negate()->as('reside outside of namespaces %s', $list);
    }

    /**
     * Match a Java-ArchUnit-style package identifier against a PHP namespace
     * string. Supports two wildcards:
     *  - `*`  matches any single segment (one path component)
     *  - `..` matches zero-or-more segments
     *
     * Identifiers may use `.` or `\\` as the segment separator; both are
     * normalized internally. Empty namespace (root) matches identifier `..`.
     *
     * @internal
     */
    public static function namespaceIdentifierMatches(string $identifier, string $namespace): bool
    {
        $tokens = self::tokenizeIdentifier($identifier);
        $segments = $namespace === '' ? [] : explode('\\', $namespace);
        return self::matchTokens($tokens, $segments, 0, 0);
    }

    /**
     * @return list<string>
     */
    private static function tokenizeIdentifier(string $identifier): array
    {
        $normalized = str_replace('\\', '.', $identifier);
        $tokens = [];
        $buf = '';
        $i = 0;
        $len = strlen($normalized);
        while ($i < $len) {
            if ($i + 1 < $len && $normalized[$i] === '.' && $normalized[$i + 1] === '.') {
                if ($buf !== '') {
                    $tokens[] = $buf;
                    $buf = '';
                }
                $tokens[] = '..';
                $i += 2;
                continue;
            }
            if ($normalized[$i] === '.') {
                if ($buf !== '') {
                    $tokens[] = $buf;
                    $buf = '';
                }
                $i++;
                continue;
            }
            $buf .= $normalized[$i];
            $i++;
        }
        if ($buf !== '') {
            $tokens[] = $buf;
        }
        return $tokens;
    }

    /**
     * @param list<string> $tokens
     * @param list<string> $segments
     */
    private static function matchTokens(array $tokens, array $segments, int $ti, int $si): bool
    {
        if ($ti === count($tokens)) {
            return $si === count($segments);
        }
        $token = $tokens[$ti];
        if ($token === '..') {
            // `..` matches zero-or-more segments; greedily try every length.
            for ($skip = 0, $remaining = count($segments) - $si; $skip <= $remaining; $skip++) {
                if (self::matchTokens($tokens, $segments, $ti + 1, $si + $skip)) {
                    return true;
                }
            }
            return false;
        }
        if ($si >= count($segments)) {
            return false;
        }
        if (!self::segmentMatches($token, $segments[$si])) {
            return false;
        }
        return self::matchTokens($tokens, $segments, $ti + 1, $si + 1);
    }

    private static function segmentMatches(string $pattern, string $segment): bool
    {
        if ($pattern === '*') {
            return true;
        }
        if (!str_contains($pattern, '*')) {
            return $pattern === $segment;
        }
        $regex = '/^' . str_replace('\\*', '[^\\\\]*', preg_quote($pattern, '/')) . '$/';
        return preg_match($regex, $segment) === 1;
    }

    // ------------------------------------------------------------ assignability / inheritance

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function assignableTo(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('be assignable to %s', $type->getDescription()),
                static function (PhpClassLike $c) use ($type): bool {
                    foreach ($c->getAllSupertypeNames() as $name) {
                        $registry = $c->_getRegistry();
                        $resolved = $registry?->tryGet(ltrim($name, '\\'));
                        if ($resolved !== null && $type->test($resolved)) {
                            return true;
                        }
                    }
                    return $type->test($c);
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("be assignable to '%s'", $fqcn),
            static fn (PhpClassLike $c): bool => $c->isAssignableTo($fqcn),
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function assignableFrom(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('be assignable from %s', $type->getDescription()),
                static function (PhpClassLike $c) use ($type): bool {
                    if ($type->test($c)) {
                        return true;
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("be assignable from '%s'", $fqcn),
            static fn (PhpClassLike $c): bool => $c->isAssignableFrom($fqcn),
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function implement(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('implement %s', $type->getDescription()),
                static function (PhpClassLike $c) use ($type): bool {
                    if (!$c instanceof PhpClass) {
                        return false;
                    }
                    foreach ($c->getAllImplementedInterfaces() as $iface) {
                        if ($type->test($iface)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("implement '%s'", $fqcn),
            static function (PhpClassLike $c) use ($fqcn): bool {
                if (!$c instanceof PhpClass) {
                    return false;
                }
                return in_array($fqcn, $c->getAllSupertypeNames(), true);
            },
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $type
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function extend(string|DescribedPredicate $type): DescribedPredicate
    {
        if ($type instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('extend %s', $type->getDescription()),
                static function (PhpClassLike $c) use ($type): bool {
                    if (!$c instanceof PhpClass) {
                        return false;
                    }
                    foreach ($c->getAllSuperclasses() as $parent) {
                        if ($type->test($parent)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($type, '\\');
        return DescribedPredicate::describe(
            sprintf("extend '%s'", $fqcn),
            static function (PhpClassLike $c) use ($fqcn): bool {
                if (!$c instanceof PhpClass) {
                    return false;
                }
                foreach ($c->getAllSuperclasses() as $parent) {
                    if ($parent->getFullName() === $fqcn) {
                        return true;
                    }
                }
                // Also match unresolved external names via raw supertype list.
                return in_array($fqcn, $c->getAllSupertypeNames(), true);
            },
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $trait
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function useTrait(string|DescribedPredicate $trait): DescribedPredicate
    {
        if ($trait instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('use trait %s', $trait->getDescription()),
                static function (PhpClassLike $c) use ($trait): bool {
                    foreach (self::usedTraitsOf($c) as $t) {
                        if ($trait->test($t)) {
                            return true;
                        }
                    }
                    return false;
                },
            );
        }
        $fqcn = ltrim($trait, '\\');
        return DescribedPredicate::describe(
            sprintf("use trait '%s'", $fqcn),
            static function (PhpClassLike $c) use ($fqcn): bool {
                foreach (self::usedTraitsOf($c) as $t) {
                    if ($t->getFullName() === $fqcn) {
                        return true;
                    }
                }
                // Unresolved trait targets via raw names.
                $names = $c instanceof PhpClass ? $c->getTraitNames()
                    : ($c instanceof PhpTrait ? $c->getUsedTraitNames() : []);
                return in_array($fqcn, $names, true);
            },
        );
    }

    /**
     * @return list<\ArchUnitPhp\Core\Domain\PhpTrait>
     */
    private static function usedTraitsOf(PhpClassLike $c): array
    {
        if ($c instanceof PhpClass) {
            return $c->getTraits();
        }
        if ($c instanceof PhpTrait) {
            return $c->getUsedTraits();
        }
        return [];
    }

    /**
     * @param class-string ...$classes
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function belongToAnyOf(string ...$classes): DescribedPredicate
    {
        $fqcns = array_values(array_map(static fn (string $c): string => ltrim($c, '\\'), $classes));
        $list = "['" . implode("', '", $fqcns) . "']";
        return DescribedPredicate::describe(
            sprintf('belong to any of %s', $list),
            static fn (PhpClassLike $c): bool => in_array($c->getFullName(), $fqcns, true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function equivalentTo(string $fqcn): DescribedPredicate
    {
        $fqcn = ltrim($fqcn, '\\');
        return DescribedPredicate::describe(
            sprintf("be equivalent to '%s'", $fqcn),
            static fn (PhpClassLike $c): bool => $c->getFullName() === $fqcn,
        );
    }

    // ------------------------------------------------------------ modifiers

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function modifier(PhpModifier $modifier): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf("have modifier '%s'", $modifier->value),
            static fn (PhpClassLike $c): bool => in_array($modifier, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isFinal(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be final',
            static fn (PhpClassLike $c): bool => in_array(PhpModifier::FINAL, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isAbstract(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be abstract',
            static fn (PhpClassLike $c): bool => in_array(PhpModifier::ABSTRACT, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isReadonly(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be readonly',
            static fn (PhpClassLike $c): bool => in_array(PhpModifier::READONLY, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isPublic(): DescribedPredicate
    {
        // Class-level visibility in PHP isn't really a thing for top-level classes.
        // For uniformity with the DSL, we say a class "is public" iff it has no
        // private/protected restriction — i.e. always true at top level. This
        // mirrors Java where top-level classes are always conceptually public.
        return DescribedPredicate::describe(
            'be public',
            static fn (PhpClassLike $c): bool => !in_array(PhpModifier::PROTECTED, $c->getModifiers(), true)
                && !in_array(PhpModifier::PRIVATE, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isProtected(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be protected',
            static fn (PhpClassLike $c): bool => in_array(PhpModifier::PROTECTED, $c->getModifiers(), true),
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isPrivate(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be private',
            static fn (PhpClassLike $c): bool => in_array(PhpModifier::PRIVATE, $c->getModifiers(), true),
        );
    }

    // ------------------------------------------------------------ kind

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isInterface(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be an interface',
            static fn (PhpClassLike $c): bool => $c instanceof PhpInterface,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isEnum(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be an enum',
            static fn (PhpClassLike $c): bool => $c instanceof PhpEnum,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isTrait(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be a trait',
            static fn (PhpClassLike $c): bool => $c instanceof PhpTrait,
        );
    }

    /**
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function isAnonymous(): DescribedPredicate
    {
        return DescribedPredicate::describe(
            'be an anonymous class',
            static fn (PhpClassLike $c): bool => $c->isAnonymous(),
        );
    }

    // ------------------------------------------------------------ annotations / attributes

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function annotatedWith(string|DescribedPredicate $attribute): DescribedPredicate
    {
        if ($attribute instanceof DescribedPredicate) {
            return DescribedPredicate::describe(
                sprintf('be annotated with %s', $attribute->getDescription()),
                static function (PhpClassLike $c) use ($attribute): bool {
                    foreach ($c->getAttributes() as $attr) {
                        $registry = $c->_getRegistry();
                        $resolved = $registry?->tryGet($attr->fqcn);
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
            static fn (PhpClassLike $c): bool => $c->isAnnotatedWith($fqcn),
        );
    }

    /**
     * @param class-string|string|DescribedPredicate<PhpClassLike> $attribute
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function metaAnnotatedWith(string|DescribedPredicate $attribute): DescribedPredicate
    {
        if ($attribute instanceof DescribedPredicate) {
            /** @var DescribedPredicate<PhpClassLike> $captured */
            $captured = $attribute;
            return DescribedPredicate::describe(
                sprintf('be meta-annotated with %s', $captured->getDescription()),
                static function (PhpClassLike $c) use ($captured): bool {
                    $registry = $c->_getRegistry();
                    if ($registry === null) {
                        return false;
                    }
                    return self::walkMetaPredicate($c->getAttributes(), $captured, $registry, [$c->getFullName() => true]);
                },
            );
        }
        $fqcn = ltrim($attribute, '\\');
        return DescribedPredicate::describe(
            sprintf("be meta-annotated with '%s'", $fqcn),
            static fn (PhpClassLike $c): bool => $c->isMetaAnnotatedWith($fqcn),
        );
    }

    /**
     * Public-internal alias for `walkMetaPredicate` consumed by sibling
     * predicate facades (`PhpMemberPredicates`, `PhpParameterPredicates`).
     *
     * @param list<\ArchUnitPhp\Core\Domain\PhpAttribute> $attributes
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @param array<string, true> $visited
     * @internal
     */
    public static function walkMetaPredicateForExternal(
        array $attributes,
        DescribedPredicate $predicate,
        \ArchUnitPhp\Core\Domain\PhpClasses $registry,
        array $visited,
    ): bool {
        return self::walkMetaPredicate($attributes, $predicate, $registry, $visited);
    }

    /**
     * @param list<\ArchUnitPhp\Core\Domain\PhpAttribute> $attributes
     * @param DescribedPredicate<PhpClassLike> $predicate
     * @param array<string, true> $visited
     */
    private static function walkMetaPredicate(
        array $attributes,
        DescribedPredicate $predicate,
        \ArchUnitPhp\Core\Domain\PhpClasses $registry,
        array $visited,
    ): bool {
        foreach ($attributes as $attr) {
            $fqcn = ltrim($attr->fqcn, '\\');
            if (isset($visited[$fqcn])) {
                continue;
            }
            $visited[$fqcn] = true;
            $resolved = $registry->tryGet($fqcn);
            if ($resolved === null) {
                continue;
            }
            if ($predicate->test($resolved)) {
                return true;
            }
            if (self::walkMetaPredicate($resolved->getAttributes(), $predicate, $registry, $visited)) {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------ containment

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpMember> $predicate
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function containAnyMembersThat(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('contain any members that %s', $predicate->getDescription()),
            static function (PhpClassLike $c) use ($predicate): bool {
                foreach ($c->getMembers() as $m) {
                    if ($predicate->test($m)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpMethod> $predicate
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function containAnyMethodsThat(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('contain any methods that %s', $predicate->getDescription()),
            static function (PhpClassLike $c) use ($predicate): bool {
                foreach ($c->getMethods() as $m) {
                    if ($predicate->test($m)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }

    /**
     * @param DescribedPredicate<\ArchUnitPhp\Core\Domain\PhpProperty> $predicate
     * @return DescribedPredicate<PhpClassLike>
     */
    public static function containAnyFieldsThat(DescribedPredicate $predicate): DescribedPredicate
    {
        return DescribedPredicate::describe(
            sprintf('contain any fields that %s', $predicate->getDescription()),
            static function (PhpClassLike $c) use ($predicate): bool {
                foreach ($c->getProperties() as $p) {
                    if ($predicate->test($p)) {
                        return true;
                    }
                }
                return false;
            },
        );
    }
}
