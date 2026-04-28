<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer;

/**
 * A discovered source file. `absolutePath` is the canonical path the importer
 * works with; `relativePath` (when known) is what's shown in `ImportOption` filters
 * and test failure messages.
 */
final readonly class Location implements \Stringable
{
    public function __construct(
        public string $absolutePath,
        public string $relativePath,
    ) {
    }

    public static function ofFile(string $absolutePath, string $rootDirectory): self
    {
        $rootDirectory = rtrim($rootDirectory, '/');
        $relative = str_starts_with($absolutePath, $rootDirectory . '/')
            ? substr($absolutePath, strlen($rootDirectory) + 1)
            : $absolutePath;
        return new self($absolutePath, $relative);
    }

    public function getAbsolutePath(): string
    {
        return $this->absolutePath;
    }

    public function getRelativePath(): string
    {
        return $this->relativePath;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->relativePath;
    }
}
