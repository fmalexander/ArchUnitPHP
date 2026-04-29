<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

use ArchUnitPhp\Lang\ArchRule;

interface MethodsShouldConjunction extends ArchRule
{
    public function andShould(): MethodsShould;

    public function orShould(): MethodsShould;
}
