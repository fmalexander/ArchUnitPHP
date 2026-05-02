<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\PHPUnit;

use ArchUnitPhp\Core\Domain\PhpClasses;
use ArchUnitPhp\Lang\ArchRule;
use ArchUnitPhp\Lang\AllowEmptyShould;
use ArchUnitPhp\Lang\ConditionEvent;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\SimpleConditionEvent;
use ArchUnitPhp\PHPUnit\AnalyzeClasses;
use ArchUnitPhp\PHPUnit\ArchTestCase;
use ArchUnitPhp\PHPUnit\ClassCache;
use ArchUnitPhp\PHPUnit\Internal\AttributeResolver;
use ArchUnitPhp\PHPUnit\Internal\FailureMessageRenderer;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ArchTestCase::class)]
#[CoversClass(FailureMessageRenderer::class)]
#[CoversClass(AttributeResolver::class)]
final class ArchTestCaseTest extends TestCase
{
    private string $tmpDir = '';

    #[\Override]
    protected function setUp(): void
    {
        ClassCache::reset();
        $this->tmpDir = sys_get_temp_dir() . '/' . uniqid('archunitphp-archtestcase-', true);
        @mkdir($this->tmpDir . '/src', 0o777, true);
    }

    #[\Override]
    protected function tearDown(): void
    {
        ClassCache::reset();
        @rmdir($this->tmpDir . '/src');
        @rmdir($this->tmpDir);
    }

    public function test_imported_classes_returns_cached_phpclasses_for_paths(): void
    {
        $instance = new PassingArchTest('test_does_nothing');
        $classes = $instance->callImportedClasses();
        self::assertSame(0, $classes->count());
    }

    public function test_imported_classes_uses_class_cache(): void
    {
        $a = (new PassingArchTest('test_does_nothing'))->callImportedClasses();
        $b = (new PassingArchTest('test_does_nothing'))->callImportedClasses();
        self::assertSame($a, $b);
    }

    public function test_assert_rule_passes_when_no_violation(): void
    {
        $instance = new PassingArchTest('test_does_nothing');
        $instance->callAssertRule(new SatisfiedRule('the rule was satisfied'));
        $this->addToAssertionCount(1);
    }

    public function test_assert_rule_throws_assertion_failed_error_on_violation(): void
    {
        $instance = new PassingArchTest('test_does_nothing');
        $this->expectException(AssertionFailedError::class);
        $instance->callAssertRule(new ViolatingRule('classes should not depend on internal', ['App\\Foo violates']));
    }

    public function test_assert_rule_message_includes_rule_description(): void
    {
        $instance = new PassingArchTest('test_does_nothing');
        try {
            $instance->callAssertRule(new ViolatingRule('classes should not depend on internal', ['App\\Foo violates']));
            self::fail('Expected AssertionFailedError');
        } catch (AssertionFailedError $e) {
            self::assertStringContainsString('classes should not depend on internal', $e->getMessage());
            self::assertStringContainsString('App\\Foo violates', $e->getMessage());
        }
    }

    public function test_assert_rule_message_includes_violation_count_and_priority(): void
    {
        $instance = new PassingArchTest('test_does_nothing');
        try {
            $instance->callAssertRule(new ViolatingRule(
                'demo rule',
                ['violation 1', 'violation 2'],
            ));
            self::fail('Expected AssertionFailedError');
        } catch (AssertionFailedError $e) {
            self::assertStringContainsString('Architecture Violation', $e->getMessage());
            self::assertStringContainsString('Priority: MEDIUM', $e->getMessage());
            self::assertStringContainsString('was violated (2 times)', $e->getMessage());
        }
    }

    public function test_imported_classes_throws_when_no_analyze_classes_attribute(): void
    {
        $instance = new TestWithoutAnalyzeClassesAttribute('test_does_nothing');
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote(TestWithoutAnalyzeClassesAttribute::class, '/') . '/');
        $instance->callImportedClasses();
    }

    public function test_imported_classes_method_is_final(): void
    {
        $reflection = new \ReflectionMethod(ArchTestCase::class, 'importedClasses');
        self::assertTrue($reflection->isFinal());
        self::assertTrue($reflection->isProtected());
    }

    public function test_assert_rule_method_is_final(): void
    {
        $reflection = new \ReflectionMethod(ArchTestCase::class, 'assertRule');
        self::assertTrue($reflection->isFinal());
        self::assertTrue($reflection->isProtected());
    }

    public function test_arch_test_case_is_abstract(): void
    {
        $reflection = new \ReflectionClass(ArchTestCase::class);
        self::assertTrue($reflection->isAbstract());
        // Subclass-of-TestCase is statically guaranteed by the `extends`
        // clause and therefore not asserted at runtime; PHPStan/Psalm
        // both treat it as a tautology.
    }
}

#[AnalyzeClasses(paths: [])]
final class PassingArchTest extends ArchTestCase
{
    public function test_does_nothing(): void
    {
        // Exists so the constructor's $name argument has something to bind
        // to. Body never runs — PHPUnit only loads the class with the same
        // short name as the file (ArchTestCaseTest), so PassingArchTest is
        // never discovered as a test class itself.
    }

    public function callImportedClasses(): PhpClasses
    {
        return $this->importedClasses();
    }

    public function callAssertRule(ArchRule $rule): void
    {
        $this->assertRule($rule);
    }
}

final class TestWithoutAnalyzeClassesAttribute extends ArchTestCase
{
    public function test_does_nothing(): void
    {
        // See PassingArchTest::test_does_nothing.
    }

    public function callImportedClasses(): PhpClasses
    {
        return $this->importedClasses();
    }
}

final class SatisfiedRule implements ArchRule
{
    public function __construct(private readonly string $description)
    {
    }

    #[\Override]
    public function check(PhpClasses $classes): void
    {
        // satisfied — no-op
    }

    #[\Override]
    public function evaluate(PhpClasses $classes): EvaluationResult
    {
        return new EvaluationResult(
            $this->description,
            Priority::MEDIUM,
            new ConditionEvents(),
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );
    }

    #[\Override]
    public function because(string $reason): self
    {
        return $this;
    }

    #[\Override]
    public function as(string $description, string|int|float ...$args): self
    {
        return new self($description);
    }

    #[\Override]
    public function allowEmptyShould(bool $allowEmptyShould): self
    {
        return $this;
    }

    #[\Override]
    public function and(ArchRule $other): self
    {
        return $this;
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->description;
    }
}

final class ViolatingRule implements ArchRule
{
    /**
     * @param list<string> $violationLines
     */
    public function __construct(
        private readonly string $description,
        private readonly array $violationLines,
    ) {
    }

    #[\Override]
    public function check(PhpClasses $classes): void
    {
    }

    #[\Override]
    public function evaluate(PhpClasses $classes): EvaluationResult
    {
        $events = new ConditionEvents();
        foreach ($this->violationLines as $line) {
            $events->add(SimpleConditionEvent::violated(null, $line));
        }
        return new EvaluationResult(
            $this->description,
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );
    }

    #[\Override]
    public function because(string $reason): self
    {
        return $this;
    }

    #[\Override]
    public function as(string $description, string|int|float ...$args): self
    {
        return new self($description, $this->violationLines);
    }

    #[\Override]
    public function allowEmptyShould(bool $allowEmptyShould): self
    {
        return $this;
    }

    #[\Override]
    public function and(ArchRule $other): self
    {
        return $this;
    }

    #[\Override]
    public function getDescription(): string
    {
        return $this->description;
    }
}
