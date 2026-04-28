<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

use ArchUnitPhp\Core\Domain\Properties\HasName;
use ArchUnitPhp\Core\Domain\Properties\HasSourceCodeLocation;

/**
 * A PHP attribute (`#[Foo(...)]`) attached to a class, member, or parameter.
 *
 * Attribute argument values are captured as their *literal source form* (string
 * representation extracted from the AST), not as evaluated runtime values, since
 * the importer does not autoload or execute target code. Phase B+ DSL predicates
 * that need richer argument inspection will extend this surface.
 *
 * @api
 */
final readonly class PhpAttribute implements HasName, HasSourceCodeLocation, \Stringable
{
    /**
     * @param string $fqcn FQCN-shaped string (not validated as a `class-string`; see PhpClassType).
     * @param array<int|string, string> $arguments Map of position (int) or name (string) to literal expression source.
     */
    public function __construct(
        public string $fqcn,
        public array $arguments,
        public SourceCodeLocation $sourceCodeLocation,
    ) {
    }

    #[\Override]
    public function getName(): string
    {
        return $this->fqcn;
    }

    /**
     * @return array<int|string, string>
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    #[\Override]
    public function getSourceCodeLocation(): SourceCodeLocation
    {
        return $this->sourceCodeLocation;
    }

    #[\Override]
    public function __toString(): string
    {
        if ($this->arguments === []) {
            return sprintf('#[%s]', $this->fqcn);
        }
        $parts = [];
        foreach ($this->arguments as $key => $value) {
            $parts[] = is_int($key) ? $value : sprintf('%s: %s', $key, $value);
        }
        return sprintf('#[%s(%s)]', $this->fqcn, implode(', ', $parts));
    }
}
