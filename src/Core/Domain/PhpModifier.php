<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * Modifiers that can appear on PHP class members and class-likes.
 *
 * `READONLY` covers both `readonly` properties (8.1+) and `readonly class` (8.2+).
 */
enum PhpModifier: string
{
    case PUBLIC = 'public';
    case PROTECTED = 'protected';
    case PRIVATE = 'private';
    case STATIC = 'static';
    case FINAL = 'final';
    case ABSTRACT = 'abstract';
    case READONLY = 'readonly';
}
