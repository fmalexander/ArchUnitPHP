<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

use ArchUnitPhp\Base\ArchUnitException;

/**
 * Parses a `composer.json` file's `autoload` (and optionally `autoload-dev`)
 * sections and yields a list of root paths that should be imported.
 *
 * Supports PSR-4 / PSR-0 / classmap / files. The resolver only returns *paths*;
 * deciding which classes those paths contain is left to the file walker.
 *
 * @internal
 */
final class ComposerAutoloadResolver
{
    /**
     * @param string $composerJsonPath Absolute path to the project's `composer.json`.
     * @return list<string> Absolute directory paths.
     */
    public static function resolveDirectories(string $composerJsonPath, bool $includeDev = false): array
    {
        $resolved = realpath($composerJsonPath);
        if ($resolved !== false) {
            $composerJsonPath = $resolved;
        }
        if (!is_file($composerJsonPath)) {
            throw new ArchUnitException(sprintf('composer.json not found at %s', $composerJsonPath));
        }
        $rootDir = dirname($composerJsonPath);
        $contents = file_get_contents($composerJsonPath);
        if ($contents === false) {
            throw new ArchUnitException(sprintf('Unable to read %s', $composerJsonPath));
        }
        try {
            $decoded = json_decode($contents, associative: true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ArchUnitException(sprintf('Malformed JSON in %s: %s', $composerJsonPath, $e->getMessage()));
        }
        if (!is_array($decoded)) {
            throw new ArchUnitException(sprintf('composer.json at %s is not a JSON object', $composerJsonPath));
        }
        /** @var array<string, mixed> $decoded */

        $result = self::extractDirectoriesFromSection($decoded, 'autoload', $rootDir);
        if ($includeDev) {
            foreach (self::extractDirectoriesFromSection($decoded, 'autoload-dev', $rootDir) as $dir) {
                $result[] = $dir;
            }
        }
        return array_values(array_unique($result));
    }

    /**
     * @param array<string, mixed> $decoded
     * @return list<string>
     */
    private static function extractDirectoriesFromSection(array $decoded, string $sectionKey, string $rootDir): array
    {
        if (!isset($decoded[$sectionKey]) || !is_array($decoded[$sectionKey])) {
            return [];
        }
        $section = $decoded[$sectionKey];

        $result = [];
        foreach (['psr-4', 'psr-0'] as $key) {
            if (!isset($section[$key]) || !is_array($section[$key])) {
                continue;
            }
            /** @var array<string, string|list<string>> $psrMap */
            $psrMap = $section[$key];
            foreach ($psrMap as $dirs) {
                $dirList = is_array($dirs) ? $dirs : [$dirs];
                foreach ($dirList as $dir) {
                    $result[] = self::resolvePath($rootDir, $dir);
                }
            }
        }
        if (isset($section['classmap']) && is_array($section['classmap'])) {
            /** @var list<string> $entries */
            $entries = $section['classmap'];
            foreach ($entries as $entry) {
                $result[] = self::resolvePath($rootDir, $entry);
            }
        }
        if (isset($section['files']) && is_array($section['files'])) {
            /** @var list<string> $entries */
            $entries = $section['files'];
            foreach ($entries as $entry) {
                $result[] = self::resolvePath($rootDir, $entry);
            }
        }
        return $result;
    }

    private static function resolvePath(string $rootDir, string $relativeOrAbsolute): string
    {
        if (str_starts_with($relativeOrAbsolute, '/')) {
            return rtrim($relativeOrAbsolute, '/');
        }
        return rtrim($rootDir . '/' . $relativeOrAbsolute, '/');
    }
}
