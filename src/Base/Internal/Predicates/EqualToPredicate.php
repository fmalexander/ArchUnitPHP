<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Predicates;

use ArchUnitPhp\Base\DescribedPredicate;

/**
 * @internal
 * @template T
 * @extends DescribedPredicate<T>
 */
final class EqualToPredicate extends DescribedPredicate
{
    /** @param T $value */
    public function __construct(private readonly mixed $value)
    {
        parent::__construct("equal to '%s'", self::format($value));
    }

    #[\Override]
    public function test(mixed $input): bool
    {
        if (is_object($this->value) && is_object($input)) {
            return $this->value == $input;
        }
        return $this->value === $input;
    }

    private static function format(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        if (is_object($value)) {
            if (method_exists($value, '__toString')) {
                return (string) $value;
            }
            return $value::class;
        }
        return get_debug_type($value);
    }
}
