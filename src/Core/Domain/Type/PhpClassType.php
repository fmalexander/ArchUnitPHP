<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Type;

/**
 * Reference to a named class, interface, trait, or enum.
 *
 * Carries the FQCN as a string. The importer's second pass resolves the FQCN to
 * a `PhpClassLike` instance from the imported set; if the class is outside the
 * import scope, it remains a "stub" with no back-link.
 */
final readonly class PhpClassType implements PhpType
{
    /**
     * Canonical FQCN — no leading backslash. Stored as-given but trimmed at
     * construction so the public surface is consistent regardless of input.
     */
    public string $fqcn;

    /**
     * @param string $fqcn FQCN-shaped string (e.g. `Foo\Bar` or `\Foo\Bar`). Not
     *   validated as a `class-string` because the importer reads source without
     *   autoloading, so recorded FQCNs may reference classes outside the
     *   surrounding autoload.
     */
    public function __construct(string $fqcn)
    {
        $this->fqcn = ltrim($fqcn, '\\');
    }

    #[\Override]
    public function getName(): string
    {
        return $this->fqcn;
    }

    #[\Override]
    public function getErasure(): array
    {
        return [$this->fqcn];
    }

    #[\Override]
    public function getAllInvolvedRawTypes(): array
    {
        return [$this->fqcn];
    }

    #[\Override]
    public function isNullable(): bool
    {
        return false;
    }

    #[\Override]
    public function __toString(): string
    {
        return '\\' . $this->fqcn;
    }
}
