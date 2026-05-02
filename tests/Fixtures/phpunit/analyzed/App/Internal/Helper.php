<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\phpunit\analyzed\App\Internal;

use ArchUnitPhp\Tests\Fixtures\phpunit\analyzed\App\Api\Controller;

/**
 * Internal-namespace class that depends on Api — exists to deliberately
 * violate the layer rule (Internal must not depend on Api). Used by
 * FailingArchitectureTest fixture.
 */
final class Helper
{
    public function adapt(Controller $c): string
    {
        return 'adapted';
    }
}
