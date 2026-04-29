<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

interface GivenMethodsConjunction
{
    public function and(): MethodsThat;

    public function or(): MethodsThat;

    public function should(): MethodsShould;
}
