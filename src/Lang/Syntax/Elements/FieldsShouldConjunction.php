<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Lang\ArchRule;

interface FieldsShouldConjunction extends ArchRule
{
    public function andShould(): FieldsShould;

    public function orShould(): FieldsShould;
}
