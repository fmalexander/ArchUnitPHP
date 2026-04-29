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

    public function test_invoke_propagates_input_through_callable(): void
    {
        $function = DescribedFunction::describe('upper', static fn (string $s): string => strtoupper($s));
        self::assertSame('HELLO', $function('hello'));
    }

    public function test_to_string_includes_description(): void
    {
        $function = DescribedFunction::describe('parse int', static fn (string $s): int => (int) $s);
        self::assertStringContainsString('parse int', (string) $function);
    }
}
