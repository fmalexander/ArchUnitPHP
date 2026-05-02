<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Importer\Internal;

/**
 * Default `ImportOption::canonicalKey()` implementation for zero-arg options:
 * the class name uniquely identifies the option's behavior.
 *
 * Parameterized options (constructors that take regex patterns, paths, flags,
 * etc.) must NOT use this trait; they declare their own `canonicalKey()` that
 * folds constructor args into the key.
 *
 * @internal
 */
trait OptionKeyByClass
{
    public function canonicalKey(): string
    {
        return static::class;
    }
}
