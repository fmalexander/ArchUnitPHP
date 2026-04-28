<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer;

/**
 * Filter applied to each discovered `Location`. `apply()` returns `true` if the
 * location should be imported, `false` to skip it. Multiple options compose with
 * AND semantics (mirrors Java's `ImportOptions`).
 *
 * Some options carry behavioral switches consumed elsewhere in the pipeline
 * (e.g. `IgnoreDocblockTypes` toggles docblock parsing); those still implement
 * `apply()` and return `true` for everything (they don't filter).
 */
interface ImportOption
{
    public function apply(Location $location): bool;
}
