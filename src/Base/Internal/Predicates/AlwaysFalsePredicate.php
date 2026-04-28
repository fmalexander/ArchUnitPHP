<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @extends DescribedPredicate<mixed>
 */
final class AlwaysFalsePredicate extends DescribedPredicate
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function __construct()
    {
        parent::__construct('always false');
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        return false;
    }
}
