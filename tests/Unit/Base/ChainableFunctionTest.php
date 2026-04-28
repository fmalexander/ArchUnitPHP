<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Base;

use ArchUnitPhp\Base\ChainableFunction;
use ArchUnitPhp\Base\DescribedPredicate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @extends ChainableFunction<string, int>
 */
final class ParseInteger extends ChainableFunction
{
    #[\Override]
    public function __invoke(mixed $input): int
    {
        /** @var string $input */
        return (int) $input;
    }
}

/**
 * @extends ChainableFunction<int, int>
 */
final class Plus extends ChainableFunction
{
    public function __construct(private readonly int $number) {}

    #[\Override]
    public function __invoke(mixed $input): int
    {
        /** @var int $input */
        return $input + $this->number;
    }
}

#[CoversClass(ChainableFunction::class)]
final class ChainableFunctionTest extends TestCase
{
    public function test_after(): void
    {
        $result = (new Plus(7))->after(new ParseInteger())('11');

        self::assertSame(18, $result);
    }

    public function test_then(): void
    {
        $result = (new ParseInteger())->then(static fn (int $n): int => $n + 7)('11');

        self::assertSame(18, $result);
    }

    public function test_is(): void
    {
        $isGreaterThan7 = DescribedPredicate::describe(
            'greater than 7',
            static fn (int $n): bool => $n > 7,
        );
        $predicate = (new ParseInteger())->is($isGreaterThan7);

        self::assertFalse($predicate->test('7'));
        self::assertTrue($predicate->test('8'));
    }
}
