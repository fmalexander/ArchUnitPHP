<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Integration\PHPUnit;

use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Drives the fixture test classes via a subprocess phpunit invocation.
 * Confirms the end-to-end story: a user extending `ArchTestCase` with the
 * declared attributes runs as a real PHPUnit test, passes when the rule
 * holds, and fails with a useful message when it doesn't.
 *
 * The subprocess avoids polluting the parent runner's `ClassCache` /
 * `ArchConfiguration` singletons.
 */
#[CoversClass(ArchTestCase::class)]
#[CoversClass(AnalyzeClasses::class)]
final class EndToEndTest extends TestCase
{
    private const PHPUNIT = __DIR__ . '/../../../vendor/bin/phpunit';

    private const FIXTURES = __DIR__ . '/../../Fixtures/phpunit/tests';

    public function test_passing_architecture_test_exits_clean(): void
    {
        [$exit, $stdout] = self::runPhpunit(self::FIXTURES . '/PassingArchitectureTest.php');
        self::assertSame(0, $exit, 'Expected pass; output was:' . "\n" . $stdout);
        self::assertStringContainsString('OK', $stdout);
    }

    public function test_failing_architecture_test_reports_violation(): void
    {
        [$exit, $stdout] = self::runPhpunit(self::FIXTURES . '/FailingArchitectureTest.php');
        self::assertNotSame(0, $exit, 'Expected failure; output was:' . "\n" . $stdout);
        self::assertStringContainsString('Architecture Violation', $stdout);
        self::assertStringContainsString('App\\Internal', $stdout);
        self::assertStringContainsString('App\\Api', $stdout);
    }

    public function test_inherited_config_test_runs_via_abstract_base(): void
    {
        [$exit, $stdout] = self::runPhpunit(self::FIXTURES . '/InheritedConfigArchitectureTest.php');
        self::assertSame(0, $exit, 'Expected pass; output was:' . "\n" . $stdout);
        self::assertStringContainsString('OK', $stdout);
    }

    public function test_filter_runs_single_method(): void
    {
        [$exit, $stdout] = self::runPhpunit(
            self::FIXTURES . '/PassingArchitectureTest.php',
            ['--filter', 'testApiClassesResideInApiNamespace'],
        );
        self::assertSame(0, $exit);
        // Exactly one test was selected.
        self::assertMatchesRegularExpression('/OK \(1 test/', $stdout);
    }

    public function test_running_whole_fixture_directory_mixes_pass_and_fail(): void
    {
        [$exit, $stdout] = self::runPhpunit(self::FIXTURES);
        // Some tests fail (the deliberate-failure fixture) so exit is non-zero.
        self::assertNotSame(0, $exit);
        // The failing rule's violation message reaches the user.
        self::assertStringContainsString('Architecture Violation', $stdout);
        // PHPUnit ran the full suite (passing + failing fixtures + inherited
        // config), reporting an aggregate count.
        self::assertMatchesRegularExpression('/Tests: \d+, Assertions: \d+/', $stdout);
    }

    /**
     * @param list<string> $extraArgs
     * @return array{int, string}
     */
    private static function runPhpunit(string $target, array $extraArgs = []): array
    {
        $bootstrap = __DIR__ . '/../../../vendor/autoload.php';
        $cmd = array_merge(
            [PHP_BINARY, self::PHPUNIT, '--no-configuration', '--bootstrap', $bootstrap, '--colors=never', '--no-progress'],
            $extraArgs,
            [$target],
        );

        $process = proc_open(
            $cmd,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            self::fail('Failed to start phpunit subprocess');
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        if ($stdout === false) {
            $stdout = '';
        }
        if ($stderr === false) {
            $stderr = '';
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);

        return [$exit, $stdout . $stderr];
    }
}
