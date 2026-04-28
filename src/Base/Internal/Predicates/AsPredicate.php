<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T
 * @extends DescribedPredicate<T>
 */
final class AsPredicate extends DescribedPredicate
{
    /** @param DescribedPredicate<T> $inner */
    public function __construct(private readonly DescribedPredicate $inner, string $description, string|int|float ...$args)
    {
        parent::__construct($description, ...$args);
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return $this->inner->test($input);
    }
}
