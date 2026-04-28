<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain;

/**
 * Kind of class-like declaration. Used internally to tag entries in the imported
 * class set; the public API discriminates via concrete subclasses of `PhpClassLike`
 * (`PhpClass` / `PhpInterface` / `PhpTrait` / `PhpEnum`).
 */
enum PhpClassKind: string
{
    case CLASS_ = 'class';
    case INTERFACE = 'interface';
    case TRAIT = 'trait';
    case ENUM = 'enum';
}
