<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\PHPUnit\Internal;

use ArchUnitPhp\Lang\AllowEmptyShould;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\SimpleConditionEvent;
use ArchUnitPhp\PHPUnit\Internal\FailureMessageRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FailureMessageRenderer::class)]
final class FailureMessageRendererTest extends TestCase
{
    public function test_renders_satisfied_result(): void
    {
        $result = new EvaluationResult(
            'classes should be public',
            Priority::MEDIUM,
            new ConditionEvents(),
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );
        self::assertSame(
            "Rule 'classes should be public' was satisfied",
            FailureMessageRenderer::render($result),
        );
    }

    public function test_renders_single_violation(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated(null, 'App\\Foo violates the rule'));
        $result = new EvaluationResult(
            'classes should not depend on internal',
            Priority::HIGH,
            $events,
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );

        $message = FailureMessageRenderer::render($result);
        self::assertStringContainsString('Architecture Violation', $message);
        self::assertStringContainsString('Priority: HIGH', $message);
        self::assertStringContainsString("Rule 'classes should not depend on internal'", $message);
        self::assertStringContainsString('App\\Foo violates the rule', $message);
    }

    public function test_renders_multiple_violations(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated(null, 'first violation'));
        $events->add(SimpleConditionEvent::violated(null, 'second violation'));
        $events->add(SimpleConditionEvent::violated(null, 'third violation'));
        $result = new EvaluationResult(
            'demo rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );

        $message = FailureMessageRenderer::render($result);
        self::assertStringContainsString('was violated (3 times)', $message);
        self::assertStringContainsString('first violation', $message);
        self::assertStringContainsString('second violation', $message);
        self::assertStringContainsString('third violation', $message);
    }

    public function test_violation_lines_appear_in_order(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated(null, 'aaa'));
        $events->add(SimpleConditionEvent::violated(null, 'bbb'));
        $events->add(SimpleConditionEvent::violated(null, 'ccc'));
        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );

        $message = FailureMessageRenderer::render($result);
        $aPos = strpos($message, 'aaa');
        $bPos = strpos($message, 'bbb');
        $cPos = strpos($message, 'ccc');
        self::assertIsInt($aPos);
        self::assertIsInt($bPos);
        self::assertIsInt($cPos);
        self::assertLessThan($bPos, $aPos);
        self::assertLessThan($cPos, $bPos);
    }

    public function test_empty_input_with_disallow_renders_specific_message(): void
    {
        $result = new EvaluationResult(
            'classes that reside in some empty namespace should be public',
            Priority::MEDIUM,
            new ConditionEvents(),
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: true,
        );

        $message = FailureMessageRenderer::render($result);
        self::assertStringContainsString('was evaluated against an empty input set', $message);
    }

    public function test_priority_low_appears_in_message(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated(null, 'a violation'));
        $result = new EvaluationResult(
            'low-prio rule',
            Priority::LOW,
            $events,
            AllowEmptyShould::ALLOW,
            inputWasEmpty: false,
        );

        $message = FailureMessageRenderer::render($result);
        self::assertStringContainsString('Priority: LOW', $message);
    }
}
