<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base;

use ArchUnitPhp\Base\Internal\Functions\DescribedFunctionFromCallable;

/**
 * @template F
 * @template T
 */
abstract class DescribedFunction implements HasDescription
{
    private readonly string $description;

    protected function __construct(string $description, string|int|float ...$args)
    {
        $this->description = $args === [] ? $description : sprintf($description, ...$args);
    }

    #[\Override]
    final public function getDescription(): string
    {
        return $this->description;
    }

    public function __toString(): string
    {
        return sprintf('%s{description=%s}', static::class, $this->description);
    }

    /**
     * @param F $input
     * @return T
     */
    abstract public function __invoke(mixed $input): mixed;

    /**
     * @template DescribeF
     * @template DescribeT
     * @param callable(DescribeF): DescribeT $function
     * @return DescribedFunction<DescribeF, DescribeT>
     */
    public static function describe(string $description, callable $function): DescribedFunction
    {
        return new DescribedFunctionFromCallable($description, $function);
    }
}
