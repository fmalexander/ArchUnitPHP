<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasName;

/**
 * A PHP namespace, identified by its FQCN-style dotted path (`Foo\Bar\Baz`).
 *
 * The root (global) namespace is represented as `''` (empty name).
 */
final readonly class PhpNamespace implements HasName, \Stringable
{
    public function __construct(public string $name)
    {
    }

    public static function root(): self
    {
        return new self('');
    }

    /**
     * Constructs a namespace from a fully-qualified class name by stripping the simple name.
     */
    public static function ofClassName(string $fqcn): self
    {
        $fqcn = ltrim($fqcn, '\\');
        $position = strrpos($fqcn, '\\');
        if ($position === false) {
            return self::root();
        }
        return new self(substr($fqcn, 0, $position));
    }

    #[\Override]
    public function getName(): string
    {
        return $this->name;
    }

    public function isRoot(): bool
    {
        return $this->name === '';
    }

    /**
     * @return list<string>
     */
    public function getSegments(): array
    {
        if ($this->name === '') {
            return [];
        }
        return explode('\\', $this->name);
    }

    public function getParent(): ?self
    {
        if ($this->name === '') {
            return null;
        }
        $position = strrpos($this->name, '\\');
        if ($position === false) {
            return self::root();
        }
        return new self(substr($this->name, 0, $position));
    }

    public function contains(self|string $other): bool
    {
        $otherName = $other instanceof self ? $other->name : $other;
        if ($this->name === '') {
            return true;
        }
        return $otherName === $this->name || str_starts_with($otherName, $this->name . '\\');
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name;
    }
}
