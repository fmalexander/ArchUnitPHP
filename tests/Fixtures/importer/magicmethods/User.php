<?php

declare(strict_types=1);

namespace ArchUnitPhp\Tests\Fixtures\importer\magicmethods;

final class User
{
    public function dynamicProp(Container $c): mixed
    {
        $c->virtualProp = 1;
        return $c->virtualProp;
    }

    public function dynamicMethod(Container $c): mixed
    {
        return $c->virtualMethod();
    }

    public function dynamicStaticMethod(): mixed
    {
        return Container::virtualStatic();
    }
}
