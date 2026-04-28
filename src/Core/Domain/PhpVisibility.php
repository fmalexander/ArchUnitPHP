<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

enum PhpVisibility: string
{
    case PUBLIC = 'public';
    case PROTECTED = 'protected';
    case PRIVATE = 'private';
}
