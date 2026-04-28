<?php

declare(strict_types=1);

namespace ArchUnitPhp\Base;

use ArchUnitPhp\Base\Internal\Predicates\AlwaysFalsePredicate;
use ArchUnitPhp\Base\Internal\Predicates\AlwaysTruePredicate;
use ArchUnitPhp\Base\Internal\Predicates\AndPredicate;
use ArchUnitPhp\Base\Internal\Predicates\AsPredicate;
use ArchUnitPhp\Base\Internal\Predicates\DescribePredicate;
use ArchUnitPhp\Base\Internal\Predicates\EqualToPredicate;
use ArchUnitPhp\Base\Internal\Predicates\GreaterThanOrEqualToPredicate;
use ArchUnitPhp\Base\Internal\Predicates\GreaterThanPredicate;
use ArchUnitPhp\Base\Internal\Predicates\LessThanOrEqualToPredicate;
use ArchUnitPhp\Base\Internal\Predicates\LessThanPredicate;
use ArchUnitPhp\Base\Internal\Predicates\NotPredicate;
use ArchUnitPhp\Base\Internal\Predicates\OnResultOfPredicate;
use ArchUnitPhp\Base\Internal\Predicates\OrPredicate;

/**
 * @template T
 */
abstract class DescribedPredicate implements HasDescription
{
    private readonly string $description;

    protected function __construct(string $description, string|int|float ...$args)
    {
        $this->description = $args === [] ? $description : sprintf($description, ...$args);
    }

    /**
     * @param T $input
     */
    abstract public function test(mixed $input): bool;

    /**
     * Allows the predicate to be used as a callable: `$predicate($input)`.
     *
     * @param T $input
     */
    final public function __invoke(mixed $input): bool
    {
        return $this->test($input);
    }

    #[\Override]
    final public function getDescription(): string
    {
        return $this->description;
    }

    public function __toString(): string
    {
        return $this->description;
    }

    /**
     * @return self<T>
     */
    public function negate(): self
    {
        return new NotPredicate($this);
    }

    /**
     * Overwrites the description of this predicate.
     *
     * @return self<T>
     */
    public function as(string $description, string|int|float ...$args): self
    {
        return new AsPredicate($this, $description, ...$args);
    }

    /**
     * @param self<T> $other
     * @return self<T>
     */
    public function and(self $other): self
    {
        return new AndPredicate($this, $other);
    }

    /**
     * @param self<T> $other
     * @return self<T>
     */
    public function or(self $other): self
    {
        return new OrPredicate($this, $other);
    }

    /**
     * @template F
     * @param callable(F): T $function
     * @return self<F>
     */
    public function onResultOf(callable $function): self
    {
        return new OnResultOfPredicate($this, $function);
    }

    /**
     * @return self<mixed>
     */
    public static function alwaysTrue(): self
    {
        return AlwaysTruePredicate::instance();
    }

    /**
     * @return self<mixed>
     */
    public static function alwaysFalse(): self
    {
        return AlwaysFalsePredicate::instance();
    }

    /**
     * @return self<mixed>
     */
    public static function equalTo(mixed $value): self
    {
        return new EqualToPredicate($value);
    }

    /**
     * @return self<int|float|string>
     */
    public static function lessThan(int|float|string $value): self
    {
        return new LessThanPredicate($value);
    }

    /**
     * @return self<int|float|string>
     */
    public static function greaterThan(int|float|string $value): self
    {
        return new GreaterThanPredicate($value);
    }

    /**
     * @return self<int|float|string>
     */
    public static function lessThanOrEqualTo(int|float|string $value): self
    {
        return new LessThanOrEqualToPredicate($value);
    }

    /**
     * @return self<int|float|string>
     */
    public static function greaterThanOrEqualTo(int|float|string $value): self
    {
        return new GreaterThanOrEqualToPredicate($value);
    }

    /**
     * @template U
     * @param callable(U): bool $predicate
     * @return self<U>
     */
    public static function describe(string $description, callable $predicate): self
    {
        return new DescribePredicate($description, $predicate);
    }

    /**
     * @template U
     * @param self<U> $predicate
     * @return self<U>
     */
    public static function not(self $predicate): self
    {
        return new NotPredicate($predicate);
    }

    /**
     * @template U
     * @param self<U> $predicate
     * @return self<U>
     */
    public static function doNot(self $predicate): self
    {
        return self::not($predicate)->as('do not %s', $predicate->getDescription());
    }

    /**
     * @template U
     * @param self<U> $predicate
     * @return self<U>
     */
    public static function doesNot(self $predicate): self
    {
        return self::not($predicate)->as('does not %s', $predicate->getDescription());
    }

    /**
     * Logical AND of any number of predicates. Empty input yields a predicate that is always false.
     *
     * @param self<mixed> ...$predicates
     * @return self<mixed>
     */
    public static function allOf(self ...$predicates): self
    {
        if ($predicates === []) {
            return self::alwaysFalse();
        }
        if (count($predicates) === 1) {
            return $predicates[0];
        }
        $result = $predicates[0];
        for ($i = 1, $n = count($predicates); $i < $n; $i++) {
            $result = $result->and($predicates[$i]);
        }
        return $result;
    }

    /**
     * Logical OR of any number of predicates. Empty input yields a predicate that is always false.
     *
     * @param self<mixed> ...$predicates
     * @return self<mixed>
     */
    public static function anyOf(self ...$predicates): self
    {
        if ($predicates === []) {
            return self::alwaysFalse();
        }
        if (count($predicates) === 1) {
            return $predicates[0];
        }
        $result = $predicates[0];
        for ($i = 1, $n = count($predicates); $i < $n; $i++) {
            $result = $result->or($predicates[$i]);
        }
        return $result;
    }
}
