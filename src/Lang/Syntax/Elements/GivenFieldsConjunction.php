<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

interface GivenFieldsConjunction
{
    public function and(): FieldsThat;

    public function or(): FieldsThat;

    public function should(): FieldsShould;
}
