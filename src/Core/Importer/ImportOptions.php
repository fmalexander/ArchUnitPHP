<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer;

use ArchUnitPhp\Core\Importer\ImportOption\IgnoreDocblockTypes;

/**
 * Composite of `ImportOption` instances. AND semantics across all options
 * (mirrors Java's `ImportOptions`).
 */
final class ImportOptions
{
    /** @var list<ImportOption> */
    private readonly array $options;

    public function __construct(ImportOption ...$options)
    {
        $this->options = array_values($options);
    }

    /**
     * @return list<ImportOption>
     */
    public function all(): array
    {
        return $this->options;
    }

    public function with(ImportOption $option): self
    {
        return new self(...$this->options, ...[$option]);
    }

    public function shouldImport(Location $location): bool
    {
        foreach ($this->options as $option) {
            if (!$option->apply($location)) {
                return false;
            }
        }
        return true;
    }

    public function ignoresDocblockTypes(): bool
    {
        foreach ($this->options as $option) {
            if ($option instanceof IgnoreDocblockTypes) {
                return true;
            }
        }
        return false;
    }
}
