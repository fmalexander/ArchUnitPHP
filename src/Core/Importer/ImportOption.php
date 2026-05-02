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
 *
 * `canonicalKey()` returns a stable string identity for cache deduplication: two
 * `ImportOption` instances with equal canonical keys must produce identical
 * filter behavior. Zero-arg options use `static::class` (via the
 * `Internal\OptionKeyByClass` trait); parameterized options fold their
 * constructor args into the key. Used by Phase C's `ClassCache` to share
 * imported `PhpClasses` across test classes that declare the same options.
 */
interface ImportOption
{
    public function apply(Location $location): bool;

    /**
     * Stable identity for cache deduplication. Equal `canonicalKey()` ⇒ equal
     * filter behavior; the reverse is also expected.
     */
    public function canonicalKey(): string;
}
