<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Internal;

/**
 * Resolves the user's `archunit.php` configuration file and merges environment-
 * variable overrides on top. Mirrors `ArchConfiguration.java`'s property-loader
 * minus Java-only system-property semantics.
 *
 * Resolution order:
 *
 *   1. `ARCHUNIT_CONFIG` env var — explicit absolute path; if set but unreadable
 *      the loader returns an empty base map and logs nothing (the caller may
 *      surface this through the standard PSR-3 plumbing if needed).
 *   2. Walk from `getcwd()` upwards toward filesystem root looking for
 *      `archunit.php`. The walk stops at any directory containing a
 *      `composer.json` (the conventional repo-root marker).
 *   3. If no file is found, the base map is empty.
 *
 * Env-var overrides: any `ARCHUNIT_<KEY>` variable becomes `<lowercased.key>`
 * with the leading `ARCHUNIT_` stripped and underscores converted to dots.
 * Example: `ARCHUNIT_ARCH_RULE_FAIL_ON_EMPTY_SHOULD=false` → key
 * `archRule.failOnEmptyShould`. The mapping is intentionally lossy on word
 * boundaries — keys with mixed-case parts are normalized via a small lookup of
 * known canonical names.
 *
 * @internal
 */
final class ConfigurationLoader
{
    private const ENV_PREFIX = 'ARCHUNIT_';
    private const CONFIG_FILE_NAME = 'archunit.php';
    private const REPO_ROOT_MARKER = 'composer.json';

    /** @var array<string, string> canonical key forms for env-var → property mapping */
    private const KEY_NORMALIZATIONS = [
        'arch.rule.fail.on.empty.should' => 'archRule.failOnEmptyShould',
    ];

    /**
     * @return array<string, string>
     */
    public static function resolve(): array
    {
        $base = self::loadBaseProperties();
        return self::mergeEnvOverrides($base);
    }

    /**
     * @return array<string, string>
     */
    private static function loadBaseProperties(): array
    {
        $explicit = getenv(self::ENV_PREFIX . 'CONFIG');
        if ($explicit !== false && $explicit !== '') {
            if (is_file($explicit) && is_readable($explicit)) {
                return self::loadFile($explicit);
            }
            return [];
        }

        $found = self::findConfigFile();
        if ($found === null) {
            return [];
        }
        return self::loadFile($found);
    }

    private static function findConfigFile(): ?string
    {
        $cwd = getcwd();
        if ($cwd === false) {
            return null;
        }
        $dir = realpath($cwd);
        if ($dir === false) {
            return null;
        }
        $visited = [];
        while (true) {
            if (isset($visited[$dir])) {
                // Symlink cycle (or filesystem root reached and dirname() is idempotent).
                return null;
            }
            $visited[$dir] = true;
            $candidate = $dir . DIRECTORY_SEPARATOR . self::CONFIG_FILE_NAME;
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
            if (is_file($dir . DIRECTORY_SEPARATOR . self::REPO_ROOT_MARKER)) {
                return null;
            }
            $parent = dirname($dir);
            if ($parent === $dir) {
                return null;
            }
            $resolved = realpath($parent);
            if ($resolved === false) {
                return null;
            }
            $dir = $resolved;
        }
    }

    /**
     * @return array<string, string>
     */
    private static function loadFile(string $path): array
    {
        try {
            /**
             * @psalm-suppress UnresolvableInclude — user config path resolved at runtime
             * @var mixed $raw
             */
            $raw = require $path;
        } catch (\Throwable) {
            return [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        /** @var mixed $value */
        foreach ($raw as $key => $value) {
            if (!is_string($key)) {
                continue;
            }
            $out[$key] = self::stringify($value);
        }
        return $out;
    }

    private static function stringify(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            default => '',
        };
    }

    /**
     * @param array<string, string> $base
     * @return array<string, string>
     */
    private static function mergeEnvOverrides(array $base): array
    {
        $envSnapshot = self::envSnapshot();
        foreach ($envSnapshot as $name => $value) {
            if (!str_starts_with($name, self::ENV_PREFIX) || $name === self::ENV_PREFIX . 'CONFIG') {
                continue;
            }
            $rawKey = strtolower(str_replace('_', '.', substr($name, strlen(self::ENV_PREFIX))));
            $key = self::KEY_NORMALIZATIONS[$rawKey] ?? $rawKey;
            $base[$key] = $value;
        }
        return $base;
    }

    /**
     * @return array<string, string>
     */
    private static function envSnapshot(): array
    {
        return getenv();
    }
}
