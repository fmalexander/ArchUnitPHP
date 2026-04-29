<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Unit\Lang;

use ArchUnitPhp\Lang\AllowEmptyShould;
use ArchUnitPhp\Lang\ConditionEvents;
use ArchUnitPhp\Lang\EvaluationResult;
use ArchUnitPhp\Lang\Internal\FilteredConditionEvent;
use ArchUnitPhp\Lang\Priority;
use ArchUnitPhp\Lang\SimpleConditionEvent;
use ArchUnitPhp\Lang\ViolationHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Ports the line-filter slice of Java's `EvaluationResultTest` —
 * `filterDescriptionsMatching(linePredicate)` — and the violation-handler
 * dispatch that Java covers in `ViolationHandlingTest`.
 */
#[CoversClass(EvaluationResult::class)]
#[CoversClass(FilteredConditionEvent::class)]
final class EvaluationResultTest extends TestCase
{
    public function test_filter_descriptions_matching_keeps_only_matching_lines(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated('Foo', 'keep this line'));
        $events->add(SimpleConditionEvent::violated('Bar', 'drop this line'));
        $events->add(SimpleConditionEvent::violated('Baz', 'keep that one'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $filtered = $result->filterDescriptionsMatching(
            static fn (string $line): bool => str_contains($line, 'keep'),
        );

        $report = $filtered->getFailureReport();
        self::assertCount(2, $report->messages->lines);
        self::assertSame(['keep this line', 'keep that one'], $report->messages->lines);
    }

    public function test_filter_drops_events_whose_lines_all_fail(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated('Foo', 'keep me'));
        $events->add(SimpleConditionEvent::violated('Bar', 'drop me'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $filtered = $result->filterDescriptionsMatching(
            static fn (string $line): bool => str_contains($line, 'keep'),
        );

        self::assertTrue($filtered->hasViolation());
        self::assertCount(1, $filtered->events->getViolating());
    }

    public function test_filter_drops_violation_when_no_lines_match(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated('Foo', 'unique line A'));
        $events->add(SimpleConditionEvent::violated('Bar', 'unique line B'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $filtered = $result->filterDescriptionsMatching(
            static fn (string $line): bool => str_contains($line, 'nonexistent'),
        );

        self::assertFalse($filtered->hasViolation());
        self::assertCount(0, $filtered->events->getViolating());
    }

    public function test_filter_passes_satisfied_events_through_unchanged(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::satisfied('Foo', 'all good'));
        $events->add(SimpleConditionEvent::violated('Bar', 'bad keep'));
        $events->add(SimpleConditionEvent::violated('Baz', 'bad drop'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $filtered = $result->filterDescriptionsMatching(
            static fn (string $line): bool => str_contains($line, 'keep') || str_contains($line, 'good'),
        );

        // All satisfied + the matching violation = 2 events.
        self::assertCount(2, $filtered->events->getEvents());
        self::assertCount(1, $filtered->events->getViolating());
    }

    public function test_filter_preserves_metadata(): void
    {
        $result = new EvaluationResult(
            'classes should be public',
            Priority::HIGH,
            new ConditionEvents(),
            AllowEmptyShould::ALLOW,
            inputWasEmpty: true,
        );

        $filtered = $result->filterDescriptionsMatching(static fn () => true);

        self::assertSame('classes should be public', $filtered->ruleDescription);
        self::assertSame(Priority::HIGH, $filtered->priority);
        self::assertSame(AllowEmptyShould::ALLOW, $filtered->allowEmptyShould);
        self::assertTrue($filtered->inputWasEmpty);
    }

    public function test_filter_corresponding_objects_preserved_through_filtered_event(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::violated('domain object', 'keep'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $filtered = $result->filterDescriptionsMatching(static fn () => true);
        $first = $filtered->events->getViolating()[0];

        self::assertSame(['domain object'], $first->getCorrespondingObjects());
    }

    public function test_handle_violations_dispatches_each_violation_to_handler(): void
    {
        $events = new ConditionEvents();
        $events->add(SimpleConditionEvent::satisfied('ok', 'no problem'));
        $events->add(SimpleConditionEvent::violated('Foo', 'first failure'));
        $events->add(SimpleConditionEvent::violated('Bar', 'second failure'));

        $result = new EvaluationResult(
            'rule',
            Priority::MEDIUM,
            $events,
            AllowEmptyShould::DISALLOW,
            inputWasEmpty: false,
        );

        $handler = new
            /** @implements ViolationHandler<mixed> */
            class implements ViolationHandler {
            /** @var list<array{objects: list<mixed>, message: string}> */
            public array $received = [];

            #[\Override]
            public function handle(array $violatingObjects, string $message): void
            {
                $this->received[] = ['objects' => $violatingObjects, 'message' => $message];
            }
        };

        $result->handleViolations($handler);

        self::assertSame(
            [
                ['objects' => ['Foo'], 'message' => 'first failure'],
                ['objects' => ['Bar'], 'message' => 'second failure'],
            ],
            $handler->received,
        );
    }
}
