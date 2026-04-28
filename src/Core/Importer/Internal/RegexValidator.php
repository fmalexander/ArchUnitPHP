<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

/**
 * Centralized regex validation for `ImportOption` filters. Constructors call
 * `validate()` to fail fast on malformed patterns; `match()` re-checks for
 * runtime errors and surfaces them as exceptions instead of silently
 * accepting the location.
 *
 * @internal
 */
final class RegexValidator
{
    /**
     * Validate a regex at construction time. Throws if the pattern is malformed.
     */
    public static function validate(string $pattern, string $context): void
    {
        if ($pattern === '') {
            throw new \InvalidArgumentException(sprintf('%s pattern must not be empty.', $context));
        }
        // PHP's preg_match emits a warning AND returns false on malformed regex;
        // suppress the warning so the exception is the user-facing signal.
        $result = @preg_match($pattern, '');
        if ($result === false) {
            $error = preg_last_error_msg();
            throw new \InvalidArgumentException(sprintf(
                '%s pattern is invalid (%s): %s',
                $context,
                $error,
                $pattern,
            ));
        }
    }

    /**
     * Apply a (pre-validated) regex. If the engine returns `false` at runtime
     * (rare — typically backtrack-limit exhaustion), throws so the failure
     * isn't silently swallowed by `!== 1` comparisons.
     *
     * @param non-empty-string $pattern
     */
    public static function match(string $pattern, string $subject): bool
    {
        $result = preg_match($pattern, $subject);
        if ($result === false) {
            throw new \RuntimeException(sprintf(
                'Regex execution failed (%s) for pattern: %s',
                preg_last_error_msg(),
                $pattern,
            ));
        }
        return $result === 1;
    }
}
