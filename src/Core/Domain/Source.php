<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * Optional metadata about the source of a class — typically the absolute file path it was loaded from.
 */
final readonly class Source implements \Stringable
{
    public function __construct(public string $filePath)
    {
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->filePath;
    }
}
