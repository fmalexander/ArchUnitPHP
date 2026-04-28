<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base\Internal\Functions;

use ArchUnitPhp\Base\DescribedFunction;

/**
 * @internal
 * @template F
 * @template T
 * @extends DescribedFunction<F, T>
 */
final class DescribedFunctionFromCallable extends DescribedFunction
{
    /** @var \Closure(F): T */
    private readonly \Closure $function;

    /** @param callable(F): T $function */
    public function __construct(string $description, callable $function)
    {
        parent::__construct($description);
        $this->function = \Closure::fromCallable($function);
    }

    #[\Override]
    public function __invoke(mixed $input): mixed
    {
        /** @var F $input */
        return ($this->function)($input);
    }
}
