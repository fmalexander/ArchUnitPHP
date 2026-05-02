<?php

declare(strict_types=1);

namespace ArchUnitPhp\PHPUnit;

use ArchUnitPhp\Lang\ArchConfiguration;
use PHPUnit\Event\TestRunner\Finished;
use PHPUnit\Event\TestRunner\FinishedSubscriber;
use PHPUnit\Event\TestRunner\Started;
use PHPUnit\Event\TestRunner\StartedSubscriber;
use PHPUnit\Runner\Extension\Extension as PHPUnitExtension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Optional PHPUnit extension wiring two cross-cutting hooks:
 *
 *   - `TestRunner\Started`: forces `ArchConfiguration` to load eagerly so any
 *     `archunit.php` config errors surface at suite start instead of at the
 *     first rule check.
 *   - `TestRunner\Finished`: clears `ClassCache` for defensive cleanup
 *     (process exits next anyway; this matters mainly for long-running
 *     watchers that re-invoke phpunit's classes in-process).
 *
 * Neither hook is load-bearing for correctness; the extension is opt-in via
 * `phpunit.xml`:
 *
 * ```xml
 * <extensions>
 *     <bootstrap class="ArchUnitPhp\PHPUnit\Extension"/>
 * </extensions>
 * ```
 *
 * Skipping the extension just means lazy config load on first `evaluate()`.
 */
final class Extension implements PHPUnitExtension
{
    #[\Override]
    public function bootstrap(
        Configuration $configuration,
        Facade $facade,
        ParameterCollection $parameters,
    ): void {
        $facade->registerSubscribers(
            new class () implements StartedSubscriber {
                #[\Override]
                public function notify(Started $event): void
                {
                    ArchConfiguration::get();
                }
            },
            new class () implements FinishedSubscriber {
                #[\Override]
                public function notify(Finished $event): void
                {
                    ClassCache::reset();
                }
            },
        );
    }
}
