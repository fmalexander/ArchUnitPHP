<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\dsl\membersample;

/**
 * Fixture for member-subject DSL tests covering PHP-specific shape:
 * promoted constructor properties, readonly, asymmetric set-visibility,
 * and PHP 8.4 property hooks.
 */
final class HookedClass
{
    public string $hooked {
        get => 'hooked';
    }

    public function __construct(
        public readonly string $promotedReadonly = 'promoted',
        protected int $promotedProtected = 0,
    ) {}

    public static function helper(): void
    {
    }
}
