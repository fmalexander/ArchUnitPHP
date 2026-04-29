<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Base\DescribedIterable;
use ArchUnitPhp\Base\DescribedPredicate;
use ArchUnitPhp\Base\HasDescription;
use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * Turns an imported `PhpClasses` collection into the iterable of objects a rule
 * actually wants to evaluate (classes, methods, properties, …). Mirrors
 * `lang/ClassesTransformer.java`.
 *
 * `that(...)` returns a *new* transformer carrying an extra filter predicate;
 * the syntax-builder layer composes successive `that()` calls into one
 * predicate stack via `DescribedPredicate::and()`.
 *
 * @template T
 */
interface ClassesTransformer extends HasDescription
{
    /**
     * @return DescribedIterable<T>
     */
    public function transform(PhpClasses $classes): DescribedIterable;

    /**
     * @param DescribedPredicate<T> $predicate
     * @return ClassesTransformer<T>
     */
    public function that(DescribedPredicate $predicate): self;

    /**
     * @return ClassesTransformer<T>
     */
    public function as(string $description, string|int|float ...$args): self;
}
