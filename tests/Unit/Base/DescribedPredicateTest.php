<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Base;

use ArchUnitPhp\Base\DescribedPredicate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/*
 * Java parity notes (vs com.tngtech.archunit.base.DescribedPredicateTest):
 * - Tests for `empty()`, `anyElementThat()`, `allElements()` are intentionally
 *   deferred to Phase B (the corresponding PHP factory methods don't exist yet).
 * - `lessThan` / `greaterThan` etc. are tested with scalars only; the Java enum
 *   ordinal-comparison case is dropped (PHP enums are not naturally comparable —
 *   users compose with `onResultOf` to extract a comparable value).
 */
#[CoversClass(DescribedPredicate::class)]
final class DescribedPredicateTest extends TestCase
{
    public function test_alwaysTrue_works(): void
    {
        $predicate = DescribedPredicate::alwaysTrue();
        self::assertTrue($predicate->test(new \stdClass()));
        self::assertSame('always true', $predicate->getDescription());
    }

    public function test_alwaysFalse_works(): void
    {
        $predicate = DescribedPredicate::alwaysFalse();
        self::assertFalse($predicate->test(new \stdClass()));
        self::assertSame('always false', $predicate->getDescription());
    }

    public function test_instance_and_works(): void
    {
        $true = DescribedPredicate::alwaysTrue();
        $false = DescribedPredicate::alwaysFalse();
        $obj = new \stdClass();

        self::assertFalse($false->and($false)->test($obj));
        self::assertFalse($false->and($true)->test($obj));
        self::assertFalse($true->and($false)->test($obj));
        self::assertTrue($true->and($true)->test($obj));
    }

    public function test_instance_or_works(): void
    {
        $true = DescribedPredicate::alwaysTrue();
        $false = DescribedPredicate::alwaysFalse();
        $obj = new \stdClass();

        self::assertFalse($false->or($false)->test($obj));
        self::assertTrue($false->or($true)->test($obj));
        self::assertTrue($true->or($false)->test($obj));
        self::assertTrue($true->or($true)->test($obj));
    }

    public function test_static_allOf_works(): void
    {
        $true = DescribedPredicate::alwaysTrue();
        $false = DescribedPredicate::alwaysFalse();
        $obj = new \stdClass();

        self::assertFalse(DescribedPredicate::allOf()->test($obj));
        self::assertTrue(DescribedPredicate::allOf($true)->test($obj));
        self::assertFalse(DescribedPredicate::allOf($false)->test($obj));

        self::assertFalse(DescribedPredicate::allOf($false, $false)->test($obj));
        self::assertFalse(DescribedPredicate::allOf($false, $true)->test($obj));
        self::assertFalse(DescribedPredicate::allOf($true, $false)->test($obj));
        self::assertTrue(DescribedPredicate::allOf($true, $true)->test($obj));

        self::assertTrue(DescribedPredicate::allOf($true, $true, $true)->test($obj));
        self::assertFalse(DescribedPredicate::allOf($true, $true, $false)->test($obj));
    }

    public function test_static_anyOf_works(): void
    {
        $true = DescribedPredicate::alwaysTrue();
        $false = DescribedPredicate::alwaysFalse();
        $obj = new \stdClass();

        self::assertFalse(DescribedPredicate::anyOf()->test($obj));
        self::assertTrue(DescribedPredicate::anyOf($true)->test($obj));
        self::assertFalse(DescribedPredicate::anyOf($false)->test($obj));

        self::assertFalse(DescribedPredicate::anyOf($false, $false)->test($obj));
        self::assertTrue(DescribedPredicate::anyOf($false, $true)->test($obj));
        self::assertTrue(DescribedPredicate::anyOf($true, $false)->test($obj));
        self::assertTrue(DescribedPredicate::anyOf($true, $true)->test($obj));

        self::assertFalse(DescribedPredicate::anyOf($false, $false, $false)->test($obj));
        self::assertTrue(DescribedPredicate::anyOf($false, $false, $true)->test($obj));
    }

    public function test_equalTo_works(): void
    {
        $predicate = DescribedPredicate::equalTo(5);

        self::assertFalse($predicate->test(4));
        self::assertSame("equal to '5'", $predicate->getDescription());
        self::assertTrue($predicate->test(5));
        self::assertFalse($predicate->test(6));

        $object = new \stdClass();
        self::assertTrue(DescribedPredicate::equalTo($object)->test($object));
    }

    public function test_lessThan_works(): void
    {
        $predicate = DescribedPredicate::lessThan(4);

        self::assertTrue($predicate->test(3));
        self::assertSame("less than '4'", $predicate->getDescription());
        self::assertFalse($predicate->test(4));
        self::assertFalse($predicate->test(5));
    }

    public function test_greaterThan_works(): void
    {
        $predicate = DescribedPredicate::greaterThan(5);

        self::assertTrue($predicate->test(6));
        self::assertSame("greater than '5'", $predicate->getDescription());
        self::assertFalse($predicate->test(5));
        self::assertFalse($predicate->test(4));
    }

    public function test_lessThanOrEqualTo_works(): void
    {
        $predicate = DescribedPredicate::lessThanOrEqualTo(5);

        self::assertTrue($predicate->test(4));
        self::assertSame("less than or equal to '5'", $predicate->getDescription());
        self::assertTrue($predicate->test(5));
        self::assertFalse($predicate->test(6));
    }

    public function test_greaterThanOrEqualTo_works(): void
    {
        $predicate = DescribedPredicate::greaterThanOrEqualTo(5);

        self::assertTrue($predicate->test(6));
        self::assertSame("greater than or equal to '5'", $predicate->getDescription());
        self::assertTrue($predicate->test(5));
        self::assertFalse($predicate->test(4));
    }

    public function test_describe_works(): void
    {
        $isEven = static fn (int $n): bool => $n % 2 === 0;
        $predicate = DescribedPredicate::describe('is even', $isEven);

        self::assertTrue($predicate->test(8));
        self::assertSame('is even', $predicate->getDescription());
        self::assertTrue($predicate->test(4));
        self::assertFalse($predicate->test(5));
    }

    /**
     * @return iterable<string, array{0: callable(DescribedPredicate<mixed>): DescribedPredicate<mixed>, 1: string}>
     */
    public static function notScenarios(): iterable
    {
        yield 'negate' => [static fn (DescribedPredicate $p): DescribedPredicate => $p->negate(), 'not'];
        yield 'not'    => [static fn (DescribedPredicate $p): DescribedPredicate => DescribedPredicate::not($p), 'not'];
        yield 'doNot'  => [static fn (DescribedPredicate $p): DescribedPredicate => DescribedPredicate::doNot($p), 'do not'];
        yield 'doesNot' => [static fn (DescribedPredicate $p): DescribedPredicate => DescribedPredicate::doesNot($p), 'does not'];
    }

    /**
     * @param callable(DescribedPredicate<mixed>): DescribedPredicate<mixed> $apply
     */
    #[DataProvider('notScenarios')]
    public function test_not_works(callable $apply, string $expectedPrefix): void
    {
        $original = DescribedPredicate::equalTo(5);
        $negated = $apply($original);

        self::assertTrue($negated->test(4));
        self::assertSame($expectedPrefix . " equal to '5'", $negated->getDescription());
        self::assertFalse($negated->test(5));
        self::assertTrue($negated->test(6));
    }

    public function test_onResultOf_works(): void
    {
        $constant = static fn (int $value): callable => static fn (mixed $_): int => $value;

        self::assertFalse(DescribedPredicate::equalTo(5)->onResultOf($constant(4))->test(new \stdClass()));
        self::assertTrue(DescribedPredicate::equalTo(5)->onResultOf($constant(5))->test(new \stdClass()));
        self::assertFalse(DescribedPredicate::equalTo(5)->onResultOf($constant(6))->test(new \stdClass()));
    }

    public function test_as_overrides_description(): void
    {
        $original = DescribedPredicate::alwaysTrue();
        $renamed = $original->as('custom %s description', 'fancy');

        self::assertTrue($renamed->test(new \stdClass()));
        self::assertSame('custom fancy description', $renamed->getDescription());
    }

    public function test_predicate_is_callable(): void
    {
        $predicate = DescribedPredicate::equalTo(42);
        // A DescribedPredicate is invokable: $predicate($input)
        self::assertTrue($predicate(42));
        self::assertFalse($predicate(43));
    }

    public function test_toString_returns_description(): void
    {
        self::assertSame('always true', (string) DescribedPredicate::alwaysTrue());
    }
}
