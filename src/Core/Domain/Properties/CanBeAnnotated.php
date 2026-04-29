<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

/**
 * Marker for things that can carry PHP attributes (`#[...]`).
 * "Annotated" in Java ArchUnit; we keep the name for parity with the Java vocabulary.
 *
 * `isAnnotatedWith` matches if **any** occurrence of the attribute is present —
 * PHP attributes are repeatable by default (`#[Attribute(IS_REPEATABLE)]`), so
 * a class with two `#[Foo]` attributes still matches `isAnnotatedWith(Foo::class)`.
 *
 * `isMetaAnnotatedWith` walks attributes-of-attributes: if `Foo` has `#[Bar]`
 * and the class declaring `Bar` itself has `#[Baz]`, then
 * `Foo->isMetaAnnotatedWith(Baz::class)` is true. The walk requires the
 * attribute class to be in the imported set; FQCNs not in scope contribute
 * nothing. A visited set guards against cycles (`#[Foo] class Bar` and
 * `#[Bar] class Foo`).
 */
interface CanBeAnnotated
{
    public function isAnnotatedWith(string $attributeFqcn): bool;

    public function isMetaAnnotatedWith(string $attributeFqcn): bool;
}
