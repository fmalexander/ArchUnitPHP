<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * A PHP type expression. Implementations form a composite tree:
 * leafs are `PhpClassType`, `PhpPrimitiveType`, `PhpSelfType`; composites are
 * `PhpUnionType`, `PhpIntersectionType`, `PhpNullableType`.
 *
 * The Java `JavaType` hierarchy is generics-flavored (parameterized / wildcard /
 * type-variable) and doesn't translate to PHP, where types are first-class
 * union/intersection/nullable composites.
 */
interface PhpType
{
    /**
     * Canonical PHP source representation, e.g. `int|string`, `Foo&Stringable`, `?Foo`, `Foo<int>`.
     */
    public function getName(): string;

    /**
     * "Erasure" — the set of concrete *named* class references this type contains.
     * Returns FQCNs as strings (resolution to `PhpClassLike` instances happens
     * later, in the importer's second pass).
     *
     * Strings are FQCN-shaped but not necessarily loadable: the importer parses
     * source without autoloading, so a recorded FQCN may not exist in the
     * surrounding application's autoload set.
     *
     * @return list<string>
     */
    public function getErasure(): array;

    /**
     * `true` if `null` is a valid value for this type — a nullable wrapper, or
     * a union containing `null`, or `mixed`.
     */
    public function isNullable(): bool;
}
