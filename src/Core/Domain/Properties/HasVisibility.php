<?php

declare(strict_types=1);

namespace ArchUnitPhp\Core\Domain\Properties;

use ArchUnitPhp\Core\Domain\PhpVisibility;

/**
 * Visibility of a member or property. PHP-specific (no Java analogue —
 * Java collapses visibility into `getModifiers()`).
 */
interface HasVisibility
{
    public function getVisibility(): PhpVisibility;

    public function isPublic(): bool;

    public function isProtected(): bool;

    public function isPrivate(): bool;
}
