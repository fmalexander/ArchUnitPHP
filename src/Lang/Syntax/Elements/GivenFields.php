<?php

declare(strict_types=1);

namespace ArchUnitPhp\Lang\Syntax\Elements;

interface GivenFields
{
    public function that(): FieldsThat;

    public function should(): FieldsShould;
}
