<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang;

use ArchUnitPhp\Core\Domain\PhpClasses;

/**
 * Anything that can be evaluated against an imported `PhpClasses` collection
 * to produce an `EvaluationResult`. Implemented by `ArchRule` and by composite
 * rules like `CompositeArchRule`. Mirrors `lang/CanBeEvaluated.java`.
 */
interface CanBeEvaluated
{
    public function evaluate(PhpClasses $classes): EvaluationResult;
}
