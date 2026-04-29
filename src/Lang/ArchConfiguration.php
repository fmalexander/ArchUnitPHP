<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

/**
 * Process-global configuration for the rule engine. Mirrors
 * `ArchConfiguration.java` minus Java-only system-property semantics.
 *
 * Phase B Session 1 ships a minimal singleton with a single property —
 * `archRule.failOnEmptyShould` — which controls whether rules whose `should()`
 * clause is evaluated against an empty input set count as violations. Phase B
 * Session 3 expands the loader to read `archunit.php` from disk and adds
 * env-var override support.
 */
final class ArchConfiguration
{
    private const FAIL_ON_EMPTY_SHOULD = 'archRule.failOnEmptyShould';

    private static ?self $instance = null;

    /** @var array<string, string> */
    private array $properties = [
        self::FAIL_ON_EMPTY_SHOULD => 'true',
    ];

    /** @var list<array<string, string>> stack of override snapshots */
    private array $stack = [];

    private function __construct()
    {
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
