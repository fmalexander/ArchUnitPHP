<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Base;

use ArchUnitPhp\Base\DescribedFunction;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DescribedFunction::class)]
final class DescribedFunctionTest extends TestCase
{
    public function test_describe_creates_described_function(): void
    {
        $function = DescribedFunction::describe('parse int', static fn (string $s): int => (int) $s);

        self::assertSame('parse int', $function->getDescription());
        self::assertSame(42, $function('42'));
    }
}
