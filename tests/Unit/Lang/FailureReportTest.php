<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\FailureMessages;
use ArchUnitPhp\Lang\FailureReport;
use ArchUnitPhp\Lang\Priority;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FailureReport::class)]
#[CoversClass(FailureMessages::class)]
final class FailureReportTest extends TestCase
{
    public function test_render_with_violations(): void
    {
        $report = new FailureReport(
            'classes should be public',
            Priority::HIGH,
            new FailureMessages(['Foo is not public', 'Bar is not public']),
        );

        $rendered = $report->toString();
        self::assertStringContainsString('Architecture Violation', $rendered);
        self::assertStringContainsString('Priority: HIGH', $rendered);
        self::assertStringContainsString("Rule 'classes should be public'", $rendered);
        self::assertStringContainsString('(2 times)', $rendered);
        self::assertStringContainsString('Foo is not public', $rendered);
        self::assertStringContainsString('Bar is not public', $rendered);
        self::assertFalse($report->isEmpty());
    }

    public function test_empty_report_renders_satisfied(): void
    {
        $report = new FailureReport(
            'classes should be public',
            Priority::MEDIUM,
            new FailureMessages([]),
        );

        self::assertTrue($report->isEmpty());
        self::assertStringContainsString('was satisfied', $report->toString());
    }

    public function test_renders_singular_violation_count_grammatically(): void
    {
        $report = new FailureReport(
            'classes should be public',
            Priority::HIGH,
            new FailureMessages(['Foo is not public']),
        );

        $rendered = $report->toString();
        self::assertStringContainsString('(1 time)', $rendered);
        self::assertStringNotContainsString('(1 times)', $rendered);
    }
}
