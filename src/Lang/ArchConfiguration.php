<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Lang\Internal\ConfigurationLoader;

/**
 * Process-global configuration for the rule engine. Mirrors
 * `ArchConfiguration.java` minus Java-only system-property semantics.
 *
 * Property values are sourced (in this order) from:
 *
 *   1. Built-in defaults (e.g. `archRule.failOnEmptyShould = true`).
 *   2. The user's `archunit.php` config file, looked up via
 *      `ConfigurationLoader::resolve()` (env var `ARCHUNIT_CONFIG` or a
 *      `composer.json`-anchored upward walk from `getcwd()`).
 *   3. `ARCHUNIT_<KEY>` environment-variable overrides, also folded in by the
 *      loader.
 *
 * Test scopes can layer further overrides via `withConfiguration()`.
 */
final class ArchConfiguration
{
    private const FAIL_ON_EMPTY_SHOULD = 'archRule.failOnEmptyShould';

    /** @var array<string, string> base defaults applied before any external config */
    private const DEFAULTS = [
        self::FAIL_ON_EMPTY_SHOULD => 'true',
    ];

    private static ?self $instance = null;

    /** @var array<string, string> */
    private array $properties;

    /** @var list<array<string, string>> stack of override snapshots */
    private array $stack = [];

    private function __construct()
    {
        $this->properties = self::loadInitialProperties();
    }

    /**
     * @return array<string, string>
     */
    private static function loadInitialProperties(): array
    {
        $loaded = ConfigurationLoader::resolve();
        return array_replace(self::DEFAULTS, $loaded);
    }

    public static function get(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Reset the singleton — used by tests that mutate properties to keep
     * them isolated. Production code should not call this.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }

    public function getProperty(string $key): string
    {
        if (!isset($this->properties[$key])) {
            throw new \OutOfBoundsException(sprintf('No configuration property %s', $key));
        }
        return $this->properties[$key];
    }

    public function getPropertyOrDefault(string $key, string $default): string
    {
        return $this->properties[$key] ?? $default;
    }

    public function setProperty(string $key, string $value): void
    {
        $this->properties[$key] = $value;
    }

    public function containsProperty(string $key): bool
    {
        return isset($this->properties[$key]);
    }

    /**
     * Reload from `archunit.php` + env vars. Used after tests mutate the
     * environment to re-read the live values.
     */
    public function reload(): void
    {
        $this->properties = self::loadInitialProperties();
    }

    public function archRuleFailOnEmptyShould(): bool
    {
        return $this->getPropertyOrDefault(self::FAIL_ON_EMPTY_SHOULD, 'true') === 'true';
    }

    /**
     * Convenience: produce the matching `AllowEmptyShould` enum case from the
     * inverse boolean.
     */
    public function failOnEmptyShouldAllowance(): AllowEmptyShould
    {
        return AllowEmptyShould::fromBoolean(!$this->archRuleFailOnEmptyShould());
    }

    /**
     * Run `$callback` with the given properties applied as overrides; restore
     * previous values when the callback returns or throws. Phase B Session 1
     * supports key/value overrides as `array<string, string>`. The callback
     * receives this `ArchConfiguration` and may inspect / further mutate it.
     *
     * @template R
     * @param array<string, string> $overrides
     * @param callable(self): R $callback
     * @return R
     */
    public function withConfiguration(array $overrides, callable $callback): mixed
    {
        $this->stack[] = $this->properties;
        try {
            foreach ($overrides as $key => $value) {
                $this->properties[$key] = $value;
            }
            return $callback($this);
        } finally {
            /** @var array<string, string> $popped */
            $popped = array_pop($this->stack);
            $this->properties = $popped;
        }
    }
}
