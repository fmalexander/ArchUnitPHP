<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * Location in the source code: a file path plus a line number.
 *
 * `lineNumber === 0` means "class-level / no specific line." Line numbers are
 * 1-based as elsewhere in PHP tooling. The string form `(path:line)` is the format
 * IDEs (PhpStorm, VS Code) recognize as a clickable location.
 */
final readonly class SourceCodeLocation implements \Stringable
{
    public function __construct(
        public string $filePath,
        public int $lineNumber = 0,
    ) {
        if ($lineNumber < 0) {
            throw new \InvalidArgumentException(sprintf('Line number must be non-negative, got %d', $lineNumber));
        }
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getLineNumber(): int
    {
        return $this->lineNumber;
    }

    public function withLineNumber(int $lineNumber): self
    {
        return new self($this->filePath, $lineNumber);
    }

    #[\Override]
    public function __toString(): string
    {
        return sprintf('(%s:%d)', $this->filePath, $this->lineNumber);
    }
}
